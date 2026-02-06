<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController
{
    #[Route('/login', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        $error = $authenticationUtils->getLastAuthenticationError();
        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->render('security/login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }

    #[Route('/logout', name: 'app_logout', methods: ['GET'])]
    public function logout(): void
    {
        throw new \LogicException('Cette méthode peut être vide - elle sera interceptée par la clé logout de votre pare-feu.');
    }

    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
        UserRepository $userRepository,
        MailerInterface $mailer
    ): Response {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $existingUser = $userRepository->findOneByEmail($user->getEmail());
            if ($existingUser) {
                $this->addFlash('error', 'Un compte existe déjà avec cet email.');
                return $this->render('security/register.html.twig', [
                    'registrationForm' => $form,
                ]);
            }

            $user->setPassword(
                $passwordHasher->hashPassword($user, $form->get('plainPassword')->getData())
            );
            $user->setRoles([User::ROLE_USER]);

            // Générer un token de vérification d'email
            $token = bin2hex(random_bytes(32));
            $user->setEmailVerificationToken($token);

            $entityManager->persist($user);
            $entityManager->flush();

            // Envoyer l'email de vérification
            $verificationUrl = $this->generateUrl('app_verify_email', ['token' => $token], UrlGeneratorInterface::ABSOLUTE_URL);
            
            $email = (new Email())
                ->from('abdelhadi.mou@gmail.com')
                ->to($user->getEmail())
                ->subject('Vérification de votre email - abdelhadi Blog')
                ->html($this->renderView('emails/verification.html.twig', [
                    'user' => $user,
                    
                    'verificationUrl' => $verificationUrl,
                ]));

            try {
                $mailer->send($email);
                $this->addFlash('success', 'Votre compte a été créé. Un email de vérification a été envoyé à ' . $user->getEmail() . '. Veuillez vérifier votre boîte mail.');
            } catch (\Exception $e) {
                // Logger l'erreur pour le débogage
                error_log('Erreur envoi email: ' . $e->getMessage());
                $this->addFlash('warning', 'Votre compte a été créé mais l\'email de vérification n\'a pas pu être envoyé. Erreur: ' . $e->getMessage() . '. Veuillez contacter l\'administrateur.');
            }

            return $this->redirectToRoute('app_login');
        }

        return $this->render('security/register.html.twig', [
            'registrationForm' => $form,
        ]);
    }

    #[Route('/verify-email/{token}', name: 'app_verify_email', methods: ['GET'])]
    public function verifyEmail(string $token, UserRepository $userRepository, EntityManagerInterface $entityManager): Response
    {
        $user = $userRepository->findOneBy(['emailVerificationToken' => $token]);

        if (!$user) {
            $this->addFlash('error', 'Token de vérification invalide.');
            return $this->redirectToRoute('app_login');
        }

        if ($user->isEmailVerified()) {
            $this->addFlash('info', 'Votre email a déjà été vérifié.');
            return $this->redirectToRoute('app_login');
        }

        // Vérifier l'email
        $user->setEmailVerifiedAt(new \DateTime());
        $user->setEmailVerificationToken(null);
        $entityManager->flush();

        $this->addFlash('success', 'Votre email a été vérifié avec succès. Vous pouvez maintenant vous connecter.');
        return $this->redirectToRoute('app_login');
    }
}
