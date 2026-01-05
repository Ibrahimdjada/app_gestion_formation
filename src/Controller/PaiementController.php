<?php

namespace App\Controller;

use App\Entity\Paiement;
use App\Form\PaiementType;
use App\Repository\PaiementRepository;
use App\Constante\Constantes;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class PaiementController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private  $paiementRepository;

    public function __construct(EntityManagerInterface $entityManager,
        PaiementRepository $paiementRepository )
    {
        $this->entityManager = $entityManager;
        $this->paiementRepository = $paiementRepository;
    }

    #[Route('/paiement', name: 'list_paiement')]
    public function index(PaiementRepository $repo): Response
    {
        $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN, Constantes::ROLE_RESPONSABLEFIN])) {
                return $this->render('ErrorPage.html.twig');
            }

        $paiements = $repo->findBy(['deletedAtPaie' => null]);
        $new = new Paiement();
        $form = $this->createForm(PaiementType::class, $new);

        $editForms = [];
        foreach ($paiements as $p) {
            $editForms[$p->getId()] = $this->createForm(PaiementType::class, $p)->createView();
        }

        return $this->render('paiement/index.html.twig', [
            'paiements' => $paiements,
            'form' => $form->createView(),
            'editForms' => $editForms,
        ]);
    }

    #[Route('/dash_paiement', name: 'dash_paiement')]
    public function AffPaiement(PaiementRepository $repo): Response
    {
        $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN, Constantes::ROLE_RESPONSABLEFIN])) {
                return $this->render('ErrorPage.html.twig');
            }

        $paiements = $repo->findBy(['deletedAtPaie' => null]);
        

        return $this->render('paiement/index.html.twig', [
            'paiements' => $paiements,
        ]);
    }

    #[Route('/paiement/new', name: 'add_paiement', methods: ['POST'])]
    public function add(Request $request, EntityManagerInterface $em): Response
    {
        $paiement = new Paiement();
        $form = $this->createForm(PaiementType::class, $paiement);
        $form->handleRequest($request);
         $dateJour = new \DateTime(); 
        if ($form->isSubmitted() && $form->isValid()) {
           
            $paiement->setCreatedBy($this->getUser());

           $paiement->setDate($dateJour);

            
            $insc = $paiement->getInscription();
            if (!$insc) {
                $this->addFlash('error', 'Inscription invalide.');
                return $this->redirectToRoute('list_paiement');
            }

            $tarif = (float) ($insc->getFormation()?->getTarif() ?? 0);
            $avance = (float) ($paiement->getAvance() ?? 0);

            
            if ($avance > $tarif) {
                $this->addFlash('error', 'La valeur de l\'avance ne peut pas dépasser le tarif de la formation.');
                return $this->redirectToRoute('list_paiement');
            }

            $paiement->setReste($tarif - $avance);

            if ($avance >= $tarif) {
                $paiement->setStatutPaiement('Payé');
                $insc->setStatutInsc('Confirmé');
                $em->persist($insc);
            } else {
                $paiement->setStatutPaiement('Non payé');
            }

            /** @var UploadedFile $uploadedFile */
            $uploadedFile = $form['fichierPaiement']->getData();
            $moyen = $paiement->getMoyen();

            if ($moyen !== 'Especes' && !$uploadedFile) {
                $this->addFlash('error', 'Le fichier de paiement est obligatoire pour ce moyen.');
                return $this->redirectToRoute('list_paiement');
            }

            if ($uploadedFile) {
                $filename = uniqid('paiement_') . '.' . $uploadedFile->guessExtension();
                $uploadedFile->move($this->getParameter('paiement_upload_dir'), $filename);
                $paiement->setFichierPaiement($filename);
            }

            $em->persist($paiement);
            $em->flush();

            $paiement->setNumeroPaiement(sprintf('Paie%04d', $paiement->getId()));
            $em->flush();

            $this->addFlash('success', 'Paiement enregistré.');
        } else {
            $this->addFlash('error', 'Erreur lors de l\'enregistrement du paiement.');
        }

        return $this->redirectToRoute('list_paiement');
    }

    #[Route('/paiement/{id}/finalize', name: 'finalize_paiement', methods: ['POST'])]
    public function finalize(Request $request, Paiement $paiement, EntityManagerInterface $em): Response
    {
       
        $reliquat = (float) $request->request->get('reliquat', 0);

        if ($reliquat <= 0) {
            $this->addFlash('error', 'Le reliquat doit être supérieur à 0.');
            return $this->redirectToRoute('list_paiement');
        }

        $ancienneAvance = (float) ($paiement->getAvance() ?? 0);
        $ancienReste = (float) ($paiement->getReste() ?? 0);

        if ($reliquat > $ancienReste) {
            $this->addFlash('error', 'Le reliquat ne peut pas dépasser le montant restant.');
            return $this->redirectToRoute('list_paiement');
        }

        $paiement->setAvance($ancienneAvance + $reliquat);
        $paiement->setReliquat($reliquat);
        $paiement->setReste($ancienReste - $reliquat);

        $insc = $paiement->getInscription();
        $tarif = (float) ($insc?->getFormation()?->getTarif() ?? 0);
        if (($paiement->getAvance() ?? 0) >= $tarif && $insc) {
            $paiement->setStatutPaiement('Payé');
            $insc->setStatutInsc('Confirmé');
            $em->persist($insc);
        }

        $paiement->setUpdatedBy($this->getUser());
        $paiement->setUpdatedAt(new \DateTime());
        $em->flush();

        $this->addFlash('success', 'Paiement finalisé.');
        return $this->redirectToRoute('list_paiement');
    }

    #[Route('/paiement/{id}/recu', name: 'paiement_recu')]
    public function recu(Paiement $paiement): Response
    {
        return $this->render('paiement/recu.html.twig', [
            'paiement' => $paiement,
        ]);
    }

    #[Route('/paiement/{id}/edit', name: 'edit_paiement', methods: ['POST'])]
    public function edit(Request $request, Paiement $paiement, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(PaiementType::class, $paiement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $paiement->setUpdatedBy($this->getUser());
            $paiement->setUpdatedAt(new \DateTime());
            $em->flush();
            $this->addFlash('success', 'Paiement mis à jour.');
        }

        return $this->redirectToRoute('list_paiement');
    }

    #[Route('/paiement/{id}/delete', name: 'delete_paiement', methods: ['POST'])]
    public function delete(Request $request, Paiement $paiement, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete'.$paiement->getId(), $request->request->get('_token'))) {
            $paiement->setDeletedAt(new \DateTime());
            $em->flush();
            $this->addFlash('success', 'Paiement supprimé.');
        }

        return $this->redirectToRoute('list_paiement');
    }

    #[Route('/paiement/{id}/annuler', name: 'annuler_paiement')]
    public function annuler(Paiement $paiement, Request $request): Response
    {
        $users = $this->getUser();
        if (!$users) {
            return $this->redirectToRoute('app_login');
        }
        $roles = $users->getRoles();
        $role = $roles[0];
        if ($role !== Constantes::ROLE_ADMIN && $role !== Constantes::ROLE_SUPER) {
            return $this->render('ErrorPage.html.twig');
        }
        // Si paramètre restore=1, on restaure 
        if ($request->query->get('restore')) {
            $paiement->setStatutPaiement('Non payé');
            $paiement->setDeletedAt(null);
            $this->entityManager->flush();
            $this->addFlash('success', 'La paiement a été restaurée avec succès.');
            return $this->redirectToRoute('liste_paiements_annulees');
        }
        // Sinon, on annule
        $paiement->setStatutPaiement('Annulée');
        $paiement->setDeletedAt(new \DateTime());
        $this->entityManager->flush();
        $this->addFlash('success', 'La paiement a été annulée avec succès.');
        return $this->redirectToRoute('list_paiement');
    }

    #[Route('/paiements/annulees', name: 'liste_paiements_annulees')]
    public function listeCommandesAnnulees(): Response
    {
        $users = $this->getUser();
        if (!$users) {
            return $this->redirectToRoute('app_login');
        }
        $roles = $users->getRoles();
        $role = $roles[0];
        if ($role !== Constantes::ROLE_ADMIN && $role !== Constantes::ROLE_SUPER) {
            return $this->render('ErrorPage.html.twig');
        }
        $paiements = $this->paiementRepository->findBy(['statutPaiement' => 'Annulée']);
        return $this->render('paiement/liste_paiements_annulees.html.twig', [
            'paiements' => $paiements
        ]);
    }

    #[Route('/apprenant/accueil/new', name: 'apprenant_add_paiement', methods: ['POST'])]
    public function addForApprenant(Request $request, EntityManagerInterface $em, \App\Repository\InscriptionRepository $inscriptionRepository): Response
    {
        $inscId = $request->request->get('paiement')['inscription'] ?? null;
        $redirectRoute = 'apprenant_home';
        $dateJour = new \DateTime();
        if (!$inscId) {
            $this->addFlash('error', 'Inscription manquante.');
            return $this->redirectToRoute($redirectRoute);
        }
        $inscription = $inscriptionRepository->find($inscId);
        if (!$inscription) {
            $this->addFlash('error', 'Inscription invalide.');
            return $this->redirectToRoute($redirectRoute);
        }
        // Vérifier qu'il n'existe pas déjà un paiement pour cette inscription
        if ($inscription->getPaiements() && count($inscription->getPaiements()) > 0) {
            $this->addFlash('error', 'Un paiement existe déjà pour cette inscription.');
            return $this->redirectToRoute($redirectRoute);
        }
        $paiement = new Paiement();
        $paiement->setInscription($inscription);
        $form = $this->createForm(PaiementType::class, $paiement);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $tarif = (float) ($inscription->getFormation()?->getTarif() ?? 0);
            $avance = (float) ($paiement->getAvance() ?? 0);
            if ($avance > $tarif) {
                $this->addFlash('error', 'La valeur de l\'avance ne peut pas dépasser le tarif de la formation.');
                return $this->redirectToRoute($redirectRoute);
            }
            $paiement->setCreatedBy($this->getUser());
            $paiement->setDate($dateJour);
            $paiement->setReste($tarif - $avance);
            if ($avance >= $tarif) {
                $paiement->setStatutPaiement('Payé');
                $inscription->setStatutInsc('Confirmé');
                $em->persist($inscription);
            } else {
                $paiement->setStatutPaiement('Non payé');
            }
            /** @var UploadedFile $uploadedFile */
            $uploadedFile = $form['fichierPaiement']->getData();
            $moyen = $paiement->getMoyen();
            if ($moyen !== 'Especes' && !$uploadedFile) {
                $this->addFlash('error', 'Le fichier de paiement est obligatoire pour ce moyen.');
                return $this->redirectToRoute($redirectRoute);
            }
            if ($uploadedFile) {
                $filename = uniqid('paiement_') . '.' . $uploadedFile->guessExtension();
                $uploadedFile->move($this->getParameter('paiement_upload_dir'), $filename);
                $paiement->setFichierPaiement($filename);
            }
            $em->persist($paiement);
            $em->flush();
            $paiement->setNumeroPaiement(sprintf('Paie%04d', $paiement->getId()));
            $em->flush();
            $this->addFlash('success', 'Paiement enregistré.');
        } else if ($form->isSubmitted()) {
            $this->addFlash('error', 'Erreur lors de l\'enregistrement du paiement. Vérifiez les champs.');
        }
        return $this->redirectToRoute($redirectRoute);
    }

    #[Route('/apprenant/accueil/{id}/finaliser', name: 'apprenant_finalize_paiement', methods: ['POST'])]
    public function finalizeForApprenant(Request $request, Paiement $paiement, EntityManagerInterface $em): Response
    {
        $redirectRoute = 'apprenant_home';
        $reliquat = (float) $request->request->get('reliquat', 0);
        $ancienneAvance = (float) ($paiement->getAvance() ?? 0);
        $ancienReste = (float) ($paiement->getReste() ?? 0);
        if ($reliquat <= 0) {
            $this->addFlash('error', 'Le reliquat doit être supérieur à 0.');
            return $this->redirectToRoute($redirectRoute);
        }
        if ($reliquat > $ancienReste) {
            $this->addFlash('error', 'Le reliquat ne peut pas dépasser le montant restant.');
            return $this->redirectToRoute($redirectRoute);
        }
        $paiement->setAvance($ancienneAvance + $reliquat);
        $paiement->setReliquat($reliquat);
        $paiement->setReste($ancienReste - $reliquat);
        $insc = $paiement->getInscription();
        $tarif = (float) ($insc?->getFormation()?->getTarif() ?? 0);
        if (($paiement->getAvance() ?? 0) >= $tarif && $insc) {
            $paiement->setStatutPaiement('Payé');
            $insc->setStatutInsc('Confirmé');
            $em->persist($insc);
        }
        $paiement->setUpdatedBy($this->getUser());
        $paiement->setUpdatedAt(new \DateTime());
        $em->flush();
        $this->addFlash('success', 'Paiement finalisé.');
        return $this->redirectToRoute($redirectRoute);
    }
}
