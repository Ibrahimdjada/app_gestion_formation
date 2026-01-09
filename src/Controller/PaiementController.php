<?php

namespace App\Controller;

use App\Entity\Paiement;
use App\Form\PaiementType;
use App\Repository\PaiementRepository;
use App\Repository\InscriptionRepository;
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

        #[Route('/apprenant/paiements', name: 'apprenant_paiements')]
    public function apprenantPaiements(PaiementRepository $repo, InscriptionRepository $inscriptionRepo): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }
        // Paiements existants
        $paiements = $repo->createQueryBuilder('p')
            ->join('p.inscription', 'i')
            ->where('i.apprenant = :apprenant')
            ->andWhere('p.deletedAtPaie IS NULL')
            ->setParameter('apprenant', $user)
            ->orderBy('p.datePaiement', 'DESC')
            ->getQuery()->getResult();

        // Inscriptions sans paiement
        $qb = $inscriptionRepo->createQueryBuilder('i');
        $inscriptionsSansPaiement = $qb
            ->leftJoin('i.paiements', 'p')
            ->where('i.apprenant = :apprenant')
            ->andWhere('i.deletedAtInsc IS NULL')
            ->andWhere($qb->expr()->orX('p.id IS NULL', 'p.deletedAtPaie IS NOT NULL'))
            ->setParameter('apprenant', $user)
            ->getQuery()->getResult();

        return $this->render('apprenant/paiements.html.twig', [
            'paiements' => $paiements,
            'inscriptionsSansPaiement' => $inscriptionsSansPaiement
        ]);
    }

#[Route('/apprenant/paiement/{id}/action', name: 'apprenant_paiement_action')]
    public function apprenantPaiementAction(Request $request, Paiement $paiement, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }
        // Vérifier que le paiement appartient à l'apprenant
        if ($paiement->getInscription()?->getApprenant() !== $user) {
            throw $this->createAccessDeniedException('Accès refusé.');
        }
        if ($request->isMethod('POST')) {
            $montant = (float) $request->request->get('montant', 0);
            $reste = (float) ($paiement->getReste() ?? 0);
            $avance = (float) ($paiement->getAvance() ?? 0);
            if ($montant <= 0 || $montant > $reste) {
                $this->addFlash('error', 'Montant invalide.');
                return $this->redirectToRoute('apprenant_paiements');
            }
            $paiement->setAvance($avance + $montant);
            $paiement->setReste($reste - $montant);
            $paiement->setReliquat($montant);
            $insc = $paiement->getInscription();
            $tarif = (float) ($insc?->getFormation()?->getTarif() ?? 0);
            if (($paiement->getAvance() ?? 0) >= $tarif && $insc) {
                $paiement->setStatutPaiement('Payé');
                $insc->setStatutInsc('Confirmé');
                $em->persist($insc);
            }
            $paiement->setUpdatedBy($user);
            $paiement->setUpdatedAt(new \DateTime());
            $em->flush();
            $this->addFlash('success', 'Paiement effectué.');
            return $this->redirectToRoute('apprenant_paiements');
        }
        return $this->render('apprenant/paiement_action.html.twig', [
            'paiement' => $paiement
        ]);
    }
        #[Route('/paiement/{id}/valider', name: 'valider_paiement')]
    public function validerPaiement(Paiement $paiement, EntityManagerInterface $em): Response
    {
        $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN, Constantes::ROLE_RESPONSABLEFIN])) {
            return $this->render('ErrorPage.html.twig');
        }
        $ancienStatut = $paiement->getStatutPaiement();
        $paiement->setStatutPaiement($ancienStatut . ' -- Validé');
        $em->flush();
        $this->addFlash('success', 'Paiement validé avec succès.');
        return $this->redirectToRoute('list_paiement');
    }

    #[Route('/paiement/{id}/refuser', name: 'refuser_paiement')]
    public function refuserPaiement(Paiement $paiement, EntityManagerInterface $em): Response
    {
        $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN, Constantes::ROLE_RESPONSABLEFIN])) {
            return $this->render('ErrorPage.html.twig');
        }
        $ancienStatut = $paiement->getStatutPaiement();
        $paiement->setStatutPaiement($ancienStatut . ' -- Refusé');
        $em->flush();
        $this->addFlash('danger', 'Paiement refusé.');
        return $this->redirectToRoute('list_paiement');
    }
}
