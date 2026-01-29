<?php

namespace App\Controller;

use App\Entity\Inscription;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class NotifierController extends AbstractController
{
    #[Route('/notifier_apprenant/{id}', name: 'notifier_apprenant', methods: ['POST'])]
    public function notifierApprenant(Inscription $inscription, EntityManagerInterface $em): RedirectResponse
    {
        $apprenant = $inscription->getApprenant();
        if ($apprenant) {
            $apprenant->addNotification(
                $inscription->getId(),
                "Votre formation '" . $inscription->getFormation()->getTitre() . "' a débuté. Merci de passer faire le paiement."
            );
            $em->persist($apprenant);
            $em->flush();
        }
        $this->addFlash('success', "L'apprenant a été notifié.");
        return $this->redirectToRoute('list_inscription');
    }
}
