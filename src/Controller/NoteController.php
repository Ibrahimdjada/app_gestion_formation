<?php

namespace App\Controller;

use App\Entity\Note;
use App\Form\NoteType;
use App\Repository\NoteRepository;
use App\Constante\Constantes;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Entity\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use App\Repository\UserRepository;
use App\Entity\Formation;

class NoteController extends AbstractController
{
    #[Route('/note', name: 'list_note')]
    public function index(NoteRepository $repo): Response
    {
        $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN, Constantes::ROLE_FORMATEUR, Constantes::ROLE_APPRENANT])) {
                    return $this->render('ErrorPage.html.twig');
                }

        $items = $repo->findBy(['deletedAtNote' => null]);
        

        return $this->render('note/index.html.twig', [
            'notes' => $items,
            
        ]);
    }

}
