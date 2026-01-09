<?php

namespace App\Controller;

use App\Entity\SupportCours;
use App\Repository\SupportCoursRepository;
use App\Constante\Constantes;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class SupportCoursController extends AbstractController
{
    #[Route('/support-cours', name: 'list_supportcours')]
    public function index(SupportCoursRepository $repo): Response
    {
        $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN, Constantes::ROLE_FORMATEUR, Constantes::ROLE_APPRENANT])) {
                    return $this->render('ErrorPage.html.twig');
                }
        
        if ($this->isGranted('ROLE_FORMATEUR')) {
            $items = $repo->createQueryBuilder('s')
                ->join('s.module', 'm')
                ->join('m.formation', 'f')
                ->where('s.deletedAtSupCour IS NULL')
                ->andWhere('f.userForm = :formateur')
                ->setParameter('formateur', $currentUser)
                ->getQuery()
                ->getResult();
        } else {
            $items = $repo->findBy(['deletedAtSupCour' => null]);
        }
        $new = new SupportCours();
       

        return $this->render('support_cours/index.html.twig', [
            'supportCours' => $items,
            'supports' => $items,
            
        ]);
    }

    #[Route('/support-cours/{id}/delete', name: 'delete_supportcours', methods: ['POST'])]
    public function delete(Request $request, SupportCours $item, EntityManagerInterface $em): Response
    {
        $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN, Constantes::ROLE_FORMATEUR])) {
                return $this->render('ErrorPage.html.twig');
            }
        if ($this->isCsrfTokenValid('delete'.$item->getId(), $request->request->get('_token'))) {
            $item->setDeletedAt(new \DateTime());
            $em->flush();
            $this->addFlash('success', 'Support supprimé.');
        }

        return $this->redirectToRoute('list_supportcours');
    }

   
}
