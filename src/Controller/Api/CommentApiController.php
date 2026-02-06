<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\Comment;
use App\Entity\Post;
use App\Repository\CommentRepository;
use App\Repository\PostRepository;
use Doctrine\ORM\EntityManagerInterface;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag(name: 'Commentaires', description: 'Gestion des commentaires')]
#[Route('/api/comments', name: 'api_comment_')]
class CommentApiController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    #[OA\Get(
        path: '/api/comments',
        summary: 'Liste tous les commentaires',
        tags: ['Commentaires'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Liste des commentaires',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(ref: new Model(type: Comment::class))
                )
            )
        ]
    )]
    public function index(CommentRepository $commentRepository): JsonResponse
    {
        $comments = $commentRepository->findAllOrderedByDate();
        
        $data = array_map(function (Comment $comment) {
            return [
                'id' => $comment->getId(),
                'content' => $comment->getContent(),
                'createdAt' => $comment->getCreatedAt()?->format('Y-m-d H:i:s'),
                'status' => $comment->getStatus(),
                'author' => $comment->getAuthor()?->getDisplayName(),
                'postId' => $comment->getPost()?->getId(),
                'postTitle' => $comment->getPost()?->getTitle(),
            ];
        }, $comments);

        return $this->json($data);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[OA\Get(
        path: '/api/comments/{id}',
        summary: 'Récupère un commentaire par son ID',
        tags: ['Commentaires'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'ID du commentaire',
                schema: new OA\Schema(type: 'integer')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Détails du commentaire',
                content: new OA\JsonContent(ref: new Model(type: Comment::class))
            ),
            new OA\Response(
                response: 404,
                description: 'Commentaire non trouvé'
            )
        ]
    )]
    public function show(Comment $comment): JsonResponse
    {
        return $this->json([
            'id' => $comment->getId(),
            'content' => $comment->getContent(),
            'createdAt' => $comment->getCreatedAt()?->format('Y-m-d H:i:s'),
            'status' => $comment->getStatus(),
            'author' => $comment->getAuthor()?->getDisplayName(),
            'postId' => $comment->getPost()?->getId(),
            'postTitle' => $comment->getPost()?->getTitle(),
        ]);
    }

    #[Route('/post/{postId}', name: 'create', requirements: ['postId' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    #[OA\Post(
        path: '/api/comments/post/{postId}',
        summary: 'Crée un nouveau commentaire sur un article',
        tags: ['Commentaires'],
        parameters: [
            new OA\Parameter(
                name: 'postId',
                in: 'path',
                required: true,
                description: 'ID de l\'article',
                schema: new OA\Schema(type: 'integer')
            )
        ],
        requestBody: new OA\RequestBody(
            description: 'Contenu du commentaire',
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'content', type: 'string', description: 'Contenu du commentaire'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Commentaire créé avec succès',
                content: new OA\JsonContent(ref: new Model(type: Comment::class))
            ),
            new OA\Response(
                response: 400,
                description: 'Données invalides'
            ),
            new OA\Response(
                response: 404,
                description: 'Article non trouvé'
            )
        ]
    )]
    public function create(
        int $postId,
        Request $request,
        PostRepository $postRepository,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        $post = $postRepository->find($postId);
        if (!$post) {
            return $this->json(['error' => 'Post not found'], 404);
        }

        $data = json_decode($request->getContent(), true);

        if (!isset($data['content']) || empty(trim($data['content']))) {
            return $this->json(['error' => 'Content is required'], 400);
        }

        $comment = new Comment();
        $comment->setContent($data['content']);
        $comment->setAuthor($this->getUser());
        $comment->setPost($post);
        $comment->setStatus(Comment::STATUS_PENDING);

        $entityManager->persist($comment);
        $entityManager->flush();

        return $this->json([
            'id' => $comment->getId(),
            'content' => $comment->getContent(),
            'createdAt' => $comment->getCreatedAt()?->format('Y-m-d H:i:s'),
            'status' => $comment->getStatus(),
            'author' => $comment->getAuthor()?->getDisplayName(),
            'postId' => $comment->getPost()?->getId(),
        ], 201);
    }

    #[Route('/{id}', name: 'update', requirements: ['id' => '\d+'], methods: ['PUT'])]
    #[IsGranted('ROLE_ADMIN')]
    #[OA\Put(
        path: '/api/comments/{id}',
        summary: 'Met à jour un commentaire',
        tags: ['Commentaires'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'ID du commentaire',
                schema: new OA\Schema(type: 'integer')
            )
        ],
        requestBody: new OA\RequestBody(
            description: 'Données du commentaire',
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'content', type: 'string'),
                    new OA\Property(property: 'status', type: 'string', enum: ['pending', 'approved', 'rejected']),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Commentaire mis à jour',
                content: new OA\JsonContent(ref: new Model(type: Comment::class))
            ),
            new OA\Response(
                response: 404,
                description: 'Commentaire non trouvé'
            )
        ]
    )]
    public function update(Comment $comment, Request $request, EntityManagerInterface $entityManager): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (isset($data['content'])) {
            $comment->setContent($data['content']);
        }
        if (isset($data['status']) && in_array($data['status'], [Comment::STATUS_PENDING, Comment::STATUS_APPROVED, Comment::STATUS_REJECTED])) {
            $comment->setStatus($data['status']);
        }

        $entityManager->flush();

        return $this->json([
            'id' => $comment->getId(),
            'content' => $comment->getContent(),
            'createdAt' => $comment->getCreatedAt()?->format('Y-m-d H:i:s'),
            'status' => $comment->getStatus(),
            'author' => $comment->getAuthor()?->getDisplayName(),
            'postId' => $comment->getPost()?->getId(),
        ]);
    }

    #[Route('/{id}', name: 'delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    #[IsGranted('ROLE_ADMIN')]
    #[OA\Delete(
        path: '/api/comments/{id}',
        summary: 'Supprime un commentaire',
        tags: ['Commentaires'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'ID du commentaire',
                schema: new OA\Schema(type: 'integer')
            )
        ],
        responses: [
            new OA\Response(
                response: 204,
                description: 'Commentaire supprimé'
            ),
            new OA\Response(
                response: 404,
                description: 'Commentaire non trouvé'
            )
        ]
    )]
    public function delete(Comment $comment, EntityManagerInterface $entityManager): JsonResponse
    {
        $entityManager->remove($comment);
        $entityManager->flush();

        return $this->json(null, 204);
    }

    #[Route('/post/{id}/approved', name: 'approved_by_post', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[OA\Get(
        path: '/api/comments/post/{id}/approved',
        summary: 'Liste les commentaires approuvés d\'un article',
        tags: ['Commentaires'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                required: true,
                description: 'ID de l\'article',
                schema: new OA\Schema(type: 'integer')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Liste des commentaires approuvés',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(ref: new Model(type: Comment::class))
                )
            )
        ]
    )]
    public function approvedByPost(Post $post, CommentRepository $commentRepository): JsonResponse
    {
        $comments = $commentRepository->findApprovedByPost($post);
        
        $data = array_map(function (Comment $comment) {
            return [
                'id' => $comment->getId(),
                'content' => $comment->getContent(),
                'createdAt' => $comment->getCreatedAt()?->format('Y-m-d H:i:s'),
                'author' => $comment->getAuthor()?->getDisplayName(),
            ];
        }, $comments);

        return $this->json($data);
    }
}
