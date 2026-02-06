<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Comment;
use App\Entity\Post;
use App\Form\CommentType;
use App\Repository\CommentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class CommentController extends AbstractController
{
    #[Route('/post/{id}/comment', name: 'app_comment_new', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function new(Request $request, Post $post, EntityManagerInterface $entityManager): Response
    {
        $comment = new Comment();
        $comment->setPost($post);
        $comment->setAuthor($this->getUser());
        $comment->setStatus(Comment::STATUS_PENDING);

        $form = $this->createForm(CommentType::class, $comment, ['admin_edit' => false]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($comment);
            $entityManager->flush();
            $this->addFlash('success', 'Votre commentaire a été envoyé et sera visible après validation.');
            return $this->redirectToRoute('app_post_show', ['id' => $post->getId()]);
        }

        return $this->redirectToRoute('app_post_show', ['id' => $post->getId()]);
    }

    #[Route('/admin/comments', name: 'app_comment_admin_index', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function adminIndex(CommentRepository $commentRepository): Response
    {
        $comments = $commentRepository->findAllOrderedByDate();

        return $this->render('admin/comment/index.html.twig', [
            'comments' => $comments,
        ]);
    }

    #[Route('/admin/comment/{id}/edit', name: 'app_comment_admin_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function adminEdit(Request $request, Comment $comment, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(CommentType::class, $comment, ['admin_edit' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Commentaire mis à jour.');
            return $this->redirectToRoute('app_comment_admin_index');
        }

        return $this->render('admin/comment/edit.html.twig', [
            'comment' => $comment,
            'form' => $form,
        ]);
    }

    #[Route('/admin/comment/{id}', name: 'app_comment_admin_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function adminDelete(Request $request, Comment $comment, EntityManagerInterface $entityManager): Response
    {
        $token = $request->request->getString('_token');
        if ($this->isCsrfTokenValid('delete' . $comment->getId(), $token)) {
            $entityManager->remove($comment);
            $entityManager->flush();
            $this->addFlash('success', 'Commentaire supprimé.');
        }
        return $this->redirectToRoute('app_comment_admin_index');
    }

    #[Route('/comment/{id}/approve', name: 'app_comment_approve', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function approve(Comment $comment, EntityManagerInterface $entityManager, Request $request): Response
    {
        $token = $request->request->getString('_token');
        if ($this->isCsrfTokenValid('approve' . $comment->getId(), $token)) {
            $comment->setStatus(Comment::STATUS_APPROVED);
            $entityManager->flush();
            $this->addFlash('success', 'Commentaire approuvé.');
        }
        return $this->redirectToRoute('app_post_show', ['id' => $comment->getPost()->getId()]);
    }

    #[Route('/comment/{id}/reject', name: 'app_comment_reject', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function reject(Comment $comment, EntityManagerInterface $entityManager, Request $request): Response
    {
        $token = $request->request->getString('_token');
        if ($this->isCsrfTokenValid('reject' . $comment->getId(), $token)) {
            $comment->setStatus(Comment::STATUS_REJECTED);
            $entityManager->flush();
            $this->addFlash('success', 'Commentaire refusé.');
        }
        return $this->redirectToRoute('app_post_show', ['id' => $comment->getPost()->getId()]);
    }
}
