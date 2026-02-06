<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[OA\Tag(name: 'Authentification', description: 'Authentification et inscription')]
#[Route('/api/auth', name: 'api_auth_')]
class AuthApiController extends AbstractController
{
    #[Route('/register', name: 'register', methods: ['POST'])]
    #[OA\Post(
        path: '/api/auth/register',
        summary: 'Inscription d\'un nouvel utilisateur',
        tags: ['Authentification'],
        requestBody: new OA\RequestBody(
            description: 'Données d\'inscription',
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'email', type: 'string', description: 'Email de l\'utilisateur'),
                    new OA\Property(property: 'password', type: 'string', description: 'Mot de passe'),
                    new OA\Property(property: 'firstName', type: 'string', description: 'Prénom'),
                    new OA\Property(property: 'lastName', type: 'string', description: 'Nom'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Utilisateur créé avec succès. Un email de vérification a été envoyé.',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string'),
                        new OA\Property(property: 'userId', type: 'integer'),
                    ]
                )
            ),
            new OA\Response(
                response: 400,
                description: 'Données invalides'
            )
        ]
    )]
    public function register(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
        UserRepository $userRepository,
        MailerInterface $mailer,
        UrlGeneratorInterface $urlGenerator
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['email']) || !isset($data['password']) || !isset($data['firstName']) || !isset($data['lastName'])) {
            return $this->json(['error' => 'Email, password, firstName and lastName are required'], 400);
        }

        if ($userRepository->findOneByEmail($data['email'])) {
            return $this->json(['error' => 'Email already exists'], 400);
        }

        $user = new User();
        $user->setEmail($data['email']);
        $user->setPassword($passwordHasher->hashPassword($user, $data['password']));
        $user->setFirstName($data['firstName']);
        $user->setLastName($data['lastName']);
        $user->setRoles([User::ROLE_USER]);

        // Génération du token de vérification
        $token = bin2hex(random_bytes(32));
        $user->setEmailVerificationToken($token);

        $entityManager->persist($user);
        $entityManager->flush();

        // Envoi de l'email de vérification
        $verificationUrl = $urlGenerator->generate(
            'app_verify_email',
            ['token' => $token],
            UrlGeneratorInterface::ABSOLUTE_URL
        );

        try {
            $email = (new Email())
                ->from('abdelhadi.mou@gmail.com')
                ->to($user->getEmail())
                ->subject('Vérification de votre email - abdelhadi Blog')
                ->html($this->renderView('emails/verification.html.twig', [
                    'user' => $user,
                    'verificationUrl' => $verificationUrl,
                ]));

            $mailer->send($email);
        } catch (\Exception $e) {
            // Log l'erreur mais ne bloque pas la création de l'utilisateur
            error_log('Erreur envoi email: ' . $e->getMessage());
        }

        return $this->json([
            'message' => 'User created successfully. Please check your email to verify your account.',
            'userId' => $user->getId(),
        ], 201);
    }

    #[Route('/verify-email/{token}', name: 'verify_email', methods: ['GET'])]
    #[OA\Get(
        path: '/api/auth/verify-email/{token}',
        summary: 'Vérifie l\'email d\'un utilisateur',
        tags: ['Authentification'],
        parameters: [
            new OA\Parameter(
                name: 'token',
                in: 'path',
                required: true,
                description: 'Token de vérification',
                schema: new OA\Schema(type: 'string')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Email vérifié avec succès',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string'),
                    ]
                )
            ),
            new OA\Response(
                response: 400,
                description: 'Token invalide'
            )
        ]
    )]
    public function verifyEmail(string $token, UserRepository $userRepository, EntityManagerInterface $entityManager): JsonResponse
    {
        $user = $userRepository->findOneBy(['emailVerificationToken' => $token]);

        if (!$user) {
            return $this->json(['error' => 'Invalid token'], 400);
        }

        $user->setEmailVerifiedAt(new \DateTime());
        $user->setEmailVerificationToken(null);

        $entityManager->flush();

        return $this->json([
            'message' => 'Email verified successfully',
        ]);
    }
}
