<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Comment;
use App\Entity\Post;
use App\Form\CommentType;
use App\Repository\CategoryRepository;
use App\Repository\PostRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/post')]
class PostController extends AbstractController
{
    #[Route('', name: 'app_post_index', methods: ['GET'])]
    public function index(Request $request, PostRepository $postRepository, CategoryRepository $categoryRepository): Response
    {
        $categoryId = $request->query->getInt('category', 0);
        $categoryId = $categoryId > 0 ? $categoryId : null;
        $searchTerm = $request->query->get('search', '');
        $searchTerm = trim($searchTerm);
        
        if (!empty($searchTerm)) {
            $posts = $postRepository->searchPublished($searchTerm, $categoryId);
        } else {
            $posts = $postRepository->findPublishedByCategory($categoryId);
        }
        
        $categories = $categoryRepository->findAllOrderedByName();

        return $this->render('post/index.html.twig', [
            'posts' => $posts,
            'categories' => $categories,
            'selectedCategory' => $categoryId,
            'searchTerm' => $searchTerm,
        ]);
    }

    #[Route('/{id}', name: 'app_post_show', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function show(Request $request, Post $post, EntityManagerInterface $entityManager): Response
    {
        $commentForm = null;
        if ($this->getUser()) {
            $comment = new Comment();
            $comment->setPost($post);
            $comment->setAuthor($this->getUser());
            $comment->setStatus(Comment::STATUS_PENDING);
            $commentForm = $this->createForm(CommentType::class, $comment, ['admin_edit' => false]);
            $commentForm->handleRequest($request);
            if ($commentForm->isSubmitted() && $commentForm->isValid()) {
                $entityManager->persist($comment);
                $entityManager->flush();
                $this->addFlash('success', 'Votre commentaire a été envoyé et sera visible après validation.');
                return $this->redirectToRoute('app_post_show', ['id' => $post->getId()]);
            }
        }

        return $this->render('post/show.html.twig', [
            'post' => $post,
            'commentForm' => $commentForm ? $commentForm->createView() : null,
        ]);
    }

}
