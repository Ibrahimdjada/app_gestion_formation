<?php

namespace App\Controller;

use App\Repository\FormationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class FormateurFormationController extends AbstractController
{
    #[Route('/formateur/dashboard/ajouter', name: 'formateur_ajouter_formation', methods: ['GET', 'POST'])]
    public function ajouter(Request $request, FormationRepository $formationRepository, EntityManagerInterface $em): Response
    {
        $message = null;
        if ($request->isMethod('POST')) {
            $titre = $request->request->get('titre');
            $dateDebut = $request->request->get('dateDebut');
            $dateFin = $request->request->get('dateFin');
            $tarif = $request->request->get('tarif');
            if ($titre && $dateDebut && $dateFin && $tarif) {
                $formation = new \App\Entity\Formation();
                $formation->setTitre($titre);
                $formation->setDateDebut(new \DateTime($dateDebut));
                $formation->setDateFin(new \DateTime($dateFin));
                $formation->setTarif((float)$tarif);
                $formation->setStatut('Non debuter');
                $formation->setCreatedAtValue();
                $formation->setCreatedBy($this->getUser());
                $formation->setUserForm($this->getUser());
                $em->persist($formation);
                $em->flush();
                $this->addFlash('success', 'Formation créée avec succès !');
                return $this->redirectToRoute('formateur_dashboard');
            } else {
                $this->addFlash('error', "Veuillez remplir tous les champs.");
                return $this->redirectToRoute('formateur_dashboard');
            }
        }
        return $this->render('formateur/ajouter_formation_modal.html.twig');
    }

    #[Route('/formateur/dashboard/{id}/gestion', name: 'formateur_gestion_formation', requirements: ['id' => '\d+'])]
    public function gestion(int $id, FormationRepository $formationRepository): Response
    {
        $formation = $formationRepository->find($id);
        if (!$formation) {
            throw $this->createNotFoundException('Formation non trouvée');
        }
        // Ici, on afficherait la gestion de la formation en modal (à intégrer dans le template)
        return $this->render('formateur/gestion_formation_modal.html.twig', [
            'formation' => $formation
        ]);
    }
}
