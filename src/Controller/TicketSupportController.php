<?php

namespace App\Controller;

use App\Entity\TicketSupport;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class TicketSupportController extends AbstractController
{
    #[Route('/apprenant/ticket/create', name: 'ticket_support_create', methods: ['GET', 'POST'])]
    public function create(Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isGranted('ROLE_APPRENANT')) {
            return $this->redirectToRoute('app_home');
        }

        $user = $this->getUser();
        $ticket = new TicketSupport();
        $ticket->setStatutTick('Nouveau');
        $ticket->setApprenant($user);

        $form = $this->createForm(\App\Form\TicketSupportType::class, $ticket);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Gestion du fichier optionnel
            $file = $form->get('fichierTick')->getData();
            if ($file) {
                $uploadsDir = $this->getParameter('kernel.project_dir') . '/public/uploads/tickets';
                if (!is_dir($uploadsDir)) {@mkdir($uploadsDir, 0755, true);}
                $filename = uniqid() . '.' . $file->getClientOriginalExtension();
                try {
                    $file->move($uploadsDir, $filename);
                    $ticket->setFichierTick($filename);
                } catch (\Exception $e) {
                    $this->addFlash('error', 'Erreur lors de l\'upload du fichier.');
                }
            }
            $em->persist($ticket);
            $em->flush();
            $this->addFlash('success', 'Réclamation enregistrée.');
            return $this->redirectToRoute('apprenant_home');
        }

        return $this->render('apprenant/ticket_support_form.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/reclamations', name: 'admin_reclamations')]
    public function index(EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $reclamations = $em->getRepository(TicketSupport::class)->findBy([], ['createdAtTick' => 'DESC']);
        return $this->render('admin/reclamations.html.twig', [
            'reclamations' => $reclamations,
        ]);
    }

        #[Route('/reclamations/{id}/action', name: 'admin_reclamation_action', methods: ['POST'])]
    public function adminReclamationAction(Request $request, TicketSupport $reclamation, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $action = $request->request->get('action');
        $token = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('reclamation_action' . $reclamation->getId(), $token)) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('admin_reclamations');
        }
        if ($action === 'pris' && $reclamation->getStatutTick() === 'Nouveau') {
            $reclamation->setStatutTick('Pris en charge');
            $this->addFlash('success', 'Réclamation prise en charge.');
        } elseif ($action === 'traite' && $reclamation->getStatutTick() === 'Pris en charge') {
            $reclamation->setStatutTick('Traité');
            $this->addFlash('success', 'Réclamation traitée.');
        } elseif ($action === 'rejete' && $reclamation->getStatutTick() === 'Nouveau') {
            $reclamation->setStatutTick('Rejeté');
            $this->addFlash('success', 'Réclamation rejetée.');
        } else {
            $this->addFlash('error', 'Action non autorisée ou statut déjà modifié.');
        }
        $em->flush();
        return $this->redirectToRoute('admin_reclamations');
    }
}
