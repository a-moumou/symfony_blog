<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Post;
use App\Form\PostType;
use App\Repository\PostRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * CRUD des articles (ROLE_ADMIN uniquement).
 */
#[Route('/admin/post')]
#[IsGranted('ROLE_ADMIN')]
class PostController extends AbstractController
{
    public function __construct(
        private readonly KernelInterface $kernel
    ) {
    }

    #[Route('', name: 'app_post_admin_index', methods: ['GET'])]
    public function index(PostRepository $postRepository): Response
    {
        $posts = $postRepository->findAllOrderedByDate();
        return $this->render('admin/post/index.html.twig', [
            'posts' => $posts,
        ]);
    }

    #[Route('/new', name: 'app_post_admin_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $post = new Post();
        $post->setAuthor($this->getUser());
        
        $form = $this->createForm(PostType::class, $post);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Définir automatiquement la date de publication à la date actuelle avec UTC+1 (Europe/Paris)
            $timezone = new \DateTimeZone('Europe/Paris');
            $post->setPublishedAt(new \DateTime('now', $timezone));
            
            // Gérer l'upload de l'image
            $pictureFile = $form->get('pictureFile')->getData();
            
            if ($pictureFile) {
                $originalFilename = pathinfo($pictureFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename . '-' . uniqid() . '.' . $pictureFile->guessExtension();

                // Créer le dossier s'il n'existe pas
                $projectDir = $this->kernel->getProjectDir();
                $uploadDir = $projectDir . '/public/uploads/posts';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                try {
                    $pictureFile->move($uploadDir, $newFilename);
                    $post->setPicture('/uploads/posts/' . $newFilename);
                } catch (FileException $e) {
                    $this->addFlash('error', 'Erreur lors de l\'upload de l\'image.');
                }
            }

            $entityManager->persist($post);
            $entityManager->flush();
            $this->addFlash('success', 'Article créé.');
            return $this->redirectToRoute('app_post_admin_index');
        }

        return $this->render('admin/post/new.html.twig', [
            'post' => $post,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_post_admin_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, Post $post, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $oldPicture = $post->getPicture();
        $form = $this->createForm(PostType::class, $post);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Gérer l'upload de l'image
            $pictureFile = $form->get('pictureFile')->getData();
            
            if ($pictureFile) {
                $originalFilename = pathinfo($pictureFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename . '-' . uniqid() . '.' . $pictureFile->guessExtension();

                // Créer le dossier s'il n'existe pas
                $projectDir = $this->kernel->getProjectDir();
                $uploadDir = $projectDir . '/public/uploads/posts';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                try {
                    $pictureFile->move($uploadDir, $newFilename);
                    
                    // Supprimer l'ancienne image si elle existe et n'est pas une URL externe
                    if ($oldPicture && !str_starts_with($oldPicture, 'http')) {
                        $oldFilePath = $projectDir . '/public' . $oldPicture;
                        if (file_exists($oldFilePath)) {
                            unlink($oldFilePath);
                        }
                    }
                    
                    $post->setPicture('/uploads/posts/' . $newFilename);
                } catch (FileException $e) {
                    $this->addFlash('error', 'Erreur lors de l\'upload de l\'image.');
                }
            }

            $entityManager->flush();
            $this->addFlash('success', 'Article mis à jour.');
            return $this->redirectToRoute('app_post_admin_index');
        }

        return $this->render('admin/post/edit.html.twig', [
            'post' => $post,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/toggle-publish', name: 'app_post_admin_toggle_publish', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function togglePublish(Request $request, Post $post, EntityManagerInterface $entityManager): Response
    {
        $token = $request->request->getString('_token');
        if ($this->isCsrfTokenValid('toggle_publish' . $post->getId(), $token)) {
            if ($post->isPublished()) {
                $post->setPublishedAt(null);
                $this->addFlash('success', 'Article dépublie.');
            } else {
                $post->setPublishedAt(new \DateTime());
                $this->addFlash('success', 'Article publié.');
            }
            $entityManager->flush();
        }
        return $this->redirectToRoute('app_post_admin_index');
    }

    #[Route('/{id}', name: 'app_post_admin_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Post $post, EntityManagerInterface $entityManager): Response
    {
        $token = $request->request->getString('_token');
        if ($this->isCsrfTokenValid('delete' . $post->getId(), $token)) {
            // Supprimer tous les commentaires associés à l'article
            foreach ($post->getComments() as $comment) {
                $entityManager->remove($comment);
            }
            
            // Supprimer l'article (les commentaires seront aussi supprimés via cascade)
            $entityManager->remove($post);
            $entityManager->flush();
            $this->addFlash('success', 'Article et tous ses commentaires supprimés.');
        }
        return $this->redirectToRoute('app_post_admin_index');
    }
}
