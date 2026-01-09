<?php

namespace App\Controller;

use App\Entity\Formation;
use App\Entity\Module;
use App\Entity\SupportCours;
use App\Form\FormationType;
use App\Form\SupportCoursModFormType;
use App\Form\ModuleType;
use App\Repository\FormationRepository;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use App\Constante\Constantes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class FormationController extends AbstractController 
{
    
    #[Route('/formation', name: 'list_formation')]
    public function index(FormationRepository $repo): Response
    {   
         $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN, Constantes::ROLE_FORMATEUR, Constantes::ROLE_APPRENANT])) {
                return $this->render('ErrorPage.html.twig');
            }
        $currentUser = $this->getUser();
        if ($this->isGranted('ROLE_APPRENANT')) {
            $today = new DateTimeImmutable('today');
            $formations = $repo->createQueryBuilder('f')
                ->andWhere('f.deletedAtForm IS NULL')
                ->andWhere('f.dateDebut > :today')
                ->setParameter('today', $today)
                ->orderBy('f.dateDebut', 'ASC')
                ->getQuery()
                ->getResult();
        } else if ($this->isGranted('ROLE_FORMATEUR')) {
            $formations = $repo->findBy([
                'deletedAtForm' => null,
                'userForm' => $currentUser
            ]);
        } else {
            $formations = $repo->findBy(['deletedAtForm' => null]);
        }
        $newFormation = new Formation();
        $form = $this->isGranted('ROLE_FORMATEUR')
            ? $this->createForm(FormationType::class, $newFormation, ['formateur_edit' => true])
            : $this->createForm(FormationType::class, $newFormation);
        $editForms = [];
        foreach ($formations as $formation) {
            $editForms[$formation->getId()] = $this->isGranted('ROLE_FORMATEUR')
                ? $this->createForm(FormationType::class, $formation, ['formateur_edit' => true])->createView()
                : $this->createForm(FormationType::class, $formation)->createView();
        }
        $moduleForms = [];
        foreach ($formations as $formation) {
            $moduleForms[$formation->getId()] =
                $this->createForm(ModuleType::class)->createView();
        }
        $supportForms = [];
        foreach ($formations as $formation) {
            foreach ($formation->getModule() as $module) {
                $supportForms[$module->getId()] = $this->createForm(SupportCoursModFormType::class, new SupportCours())->createView();
            }
        }
                return $this->render('formation/indexFormation.html.twig', [
            'formations' => $formations,
            'form' => $form->createView(),
            'editForms' => $editForms,
            'moduleForms' => $moduleForms,
            'supportForms' => $supportForms, 
        ]);
    }

    #[Route('/dash_formation', name: 'dash_formation')]
    public function AffFormation(FormationRepository $repo): Response
    {   
         $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN, Constantes::ROLE_FORMATEUR, Constantes::ROLE_APPRENANT])) {
                return $this->render('ErrorPage.html.twig');
            }
        $currentUser = $this->getUser();
        if ($this->isGranted('ROLE_APPRENANT')) {
            $today = new DateTimeImmutable('today');
            $formations = $repo->createQueryBuilder('f')
                ->andWhere('f.deletedAtForm IS NULL')
                ->andWhere('f.dateDebut > :today')
                ->setParameter('today', $today)
                ->orderBy('f.dateDebut', 'ASC')
                ->getQuery()
                ->getResult();
        } else {
            $formations = $repo->findBy(['deletedAtForm' => null]);
        }
        
                return $this->render('formation/AffindexFormation.html.twig', [
            'formations' => $formations,
            
        ]);
    }


    #[Route('/formation/new', name: 'add_formation', methods: ['POST'])]
    public function add(Request $request, EntityManagerInterface $em, ValidatorInterface $validator): Response
    {
        $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN, Constantes::ROLE_FORMATEUR])) {
                return $this->render('ErrorPage.html.twig');
            }
        $formation = new Formation();
        $form = $this->isGranted('ROLE_FORMATEUR')
            ? $this->createForm(FormationType::class, $formation, ['formateur_edit' => true])
            : $this->createForm(FormationType::class, $formation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
           
            $existing = $em->getRepository(Formation::class)->findOneBy(['titre' => $formation->getTitre()]);
            if ($existing) {
                $this->addFlash('error', 'Une formation avec ce titre existe déjà.');
                return $this->redirectToRoute('list_formation');
            }
            $formation->setStatut('Non debuter');

            if ($formation->getDateFin() <= $formation->getDateDebut()) {
                $this->addFlash('error', 'La date de fin doit être postérieure à la date de début.');
                return $this->redirectToRoute('list_formation');
            }

            $user = $this->getUser();
            if ($user) {
                $formation->setCreatedBy($user);
            }
            $em->persist($formation);
            $em->flush();

            $this->addFlash('success', 'Formation ajoutée avec succès.');
        } else {
            $this->addFlash('error', 'Certains champs sont invalides.');
        }

        return $this->redirectToRoute('list_formation');
    }

    #[Route('/edit/{id}', name: 'edit_formation', methods: ['POST'])]
    public function edit(Request $request, Formation $formation, EntityManagerInterface $em): Response
    {
        $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN, Constantes::ROLE_FORMATEUR])) {
                return $this->render('ErrorPage.html.twig');
            }
        $form = $this->isGranted('ROLE_FORMATEUR')
            ? $this->createForm(FormationType::class, $formation, ['formateur_edit' => true])
            : $this->createForm(FormationType::class, $formation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $formation->setUpdatedBy($this->getUser());
            $formation->setUpdatedAt(new \DateTime());
            if ($formation->getDateFin() <= $formation->getDateDebut()) {
                $this->addFlash('error', 'La date de fin doit être postérieure à la date de début.');
                return $this->redirectToRoute('list_formation');
            }
            if ($this->isGranted('ROLE_FORMATEUR')) {
                $formation->setUserForm($this->getUser());
            }
            $em->flush();
            $this->addFlash('success', 'Formation mise à jour avec succès.');
        }

        return $this->redirectToRoute('list_formation');
    }

    #[Route('/delete/{id}', name: 'delete_formation', methods: ['POST'])]
    public function delete(Request $request, Formation $formation, EntityManagerInterface $em): Response
    {
        $currentUser = $this->getUser();
        if (!\App\Security\RoleChecker::hasAny($currentUser, [Constantes::ROLE_ADMIN, Constantes::ROLE_FORMATEUR])) {
                return $this->render('ErrorPage.html.twig');
            }
        if ($this->isCsrfTokenValid('delete' . $formation->getId(), $request->request->get('_token'))) {
            $formation->setDeletedAt(new \DateTime());
            $em->flush();
            $this->addFlash('success', 'Formation supprimée avec succès.');
        }

        return $this->redirectToRoute('list_formation');
    }

    #[Route('/formation/{id}/module/add', name: 'add_module', methods: ['POST'])]
    public function addModule(
        Formation $formation,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $module = new Module();
        $module->setFormation($formation);
        $module->setCreatedBy($this->getUser());

        $form = $this->createForm(ModuleType::class, $module);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            $dateDebutMod = $module->getDateDebutMod();
            $dateFinMod   = $module->getDateFinMod();

            if ($dateDebutMod < $formation->getDateDebut() || $dateFinMod > $formation->getDateFin()) {
                $this->addFlash('error', 'Les dates du module doivent être comprises entre les dates de la formation.');
                return $this->redirectToRoute('list_formation');
            }

            $existingModules = $em->getRepository(Module::class)->findBy(['formation' => $formation]);

            foreach ($existingModules as $existingModule) {
                if ($existingModule->getTitreMod() === $module->getTitreMod()) {
                    $this->addFlash('error', 'Un module avec ce titre existe déjà pour cette formation.');
                    return $this->redirectToRoute('list_formation');
                }
                if ($existingModule->getOrdre() === $module->getOrdre()) {
                    $this->addFlash('error', 'L’ordre du module doit être unique dans la formation.');
                    return $this->redirectToRoute('list_formation');
                }
            }

            $em->persist($module);
            $em->flush();

            /** @var UploadedFile $uploadedFile */
            $uploadedFile = $form->get('fichierSupport')->getData();
            if ($uploadedFile) {
                $filename = uniqid('support_') . '.' . $uploadedFile->guessExtension();
                $uploadedFile->move($this->getParameter('support_upload_dir'), $filename);

                $support = new SupportCours();
                $support->setTitreSupport($module->getTitreMod()); // par défaut, le titre du module
                $support->setFichierSupport($filename);
                $support->setModule($module);
                $support->setFormateur($this->getUser());
                $support->setCreatedBy($this->getUser());

                $em->persist($support);
                $em->flush();
            }

            $this->addFlash('success', 'Module ajouté avec succès.');
        } else {
            $this->addFlash('error', 'Erreur lors de l\'ajout du module.');
        }

        return $this->redirectToRoute('list_formation');
    }

    #[Route('/module/{id}/support/add', name: 'add_support', methods: ['POST'])]
    public function addSupport(
        Module $module,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $support = new SupportCours();
        $form = $this->createForm(SupportCoursModFormType::class, $support);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile $uploadedFile */
            $uploadedFile = $form['fichierSupport']->getData();

            if ($uploadedFile) {
                $filename = uniqid('support_') . '.' . $uploadedFile->guessExtension();
                $uploadedFile->move($this->getParameter('support_upload_dir'), $filename);

                $support->setFichierSupport($filename);
                // Compter les supports existants du module
                $existingCount = count(
                    $module->getSupportCours()->filter(
                        fn($s) => $s->getDeletedAt() === null
                    )
                );

                $numero = $existingCount + 1;

                // Titre du support
                $support->setTitreSupport($module->getTitreMod() . $numero);
                // $support->setTitreSupport($module->getTitreMod()); // titre par défaut
                $support->setModule($module);
                $support->setFormateur($this->getUser());
                $support->setCreatedBy($this->getUser());

                $em->persist($support);
                $em->flush();

                $this->addFlash('success', 'Support ajouté avec succès.');
            } else {
                $this->addFlash('error', 'Aucun fichier sélectionné.');
            }
        } else {
            $this->addFlash('error', 'Erreur lors de l\'ajout du support.');
        }

        return $this->redirectToRoute('list_formation');
    }

    #[Route('/module/{id}/delete', name: 'delete_module', methods: ['POST'])]
    public function deleteModule(
        Request $request,
        Module $module,
        EntityManagerInterface $em
    ): Response {

    if (!$this->isCsrfTokenValid('delete_module' . $module->getId(), $request->request->get('_token'))) {
        $this->addFlash('error', 'Token CSRF invalide.');
        return $this->redirectToRoute('list_formation');
    }

    // Supprimer tous les supports associés
    foreach ($module->getSupportCours() as $support) {
        $filePath = $this->getParameter('support_upload_dir') . '/' . $support->getFichierSupport();
        if (file_exists($filePath)) {
            unlink($filePath);
        }
        $support->setDeletedAt(new \DateTime());
        $em->remove($support);
    }

    
    $module->setDeletedAt(new \DateTime()); 
    $em->remove($module);

    $em->flush();

    $this->addFlash('success', 'Module et tous ses supports supprimés avec succès.');

    return $this->redirectToRoute('list_formation');

    }


} 

