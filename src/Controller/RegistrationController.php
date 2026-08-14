<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use App\Security\EmailVerifier;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mime\Address;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use SymfonyCasts\Bundle\VerifyEmail\Exception\VerifyEmailExceptionInterface;

class RegistrationController extends AbstractController
{
    public function __construct(
        private EmailVerifier $emailVerifier,
    ) {
    }

    #[Route('/register', name: 'app_register')]
    public function register(
        Request $request,
        UserPasswordHasherInterface $userPasswordHasher,
        EntityManagerInterface $entityManager,
    ): Response {
        $user = new User();

        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $user->setPassword(
                $userPasswordHasher->hashPassword(
                    $user,
                    $form->get('plainPassword')->getData()
                )
            );

            $user->setRoles(['ROLE_USER']);
            $user->setIsVerified(false);

            $entityManager->persist($user);
            $entityManager->flush();

            $this->emailVerifier->sendEmailConfirmation(
                'app_verify_email',
                $user,
                (new TemplatedEmail())
                    ->from(new Address('stubborn@blabla.com', 'Stubborn'))
                    ->to((string) $user->getEmail())
                    ->subject('Confirmez votre inscription à Stubborn')
                    ->htmlTemplate('registration/confirmation_email.html.twig')
            );

            $this->addFlash(
                'success',
                'Votre compte a été créé. Consultez votre e-mail pour confirmer votre inscription.'
            );

            return $this->redirectToRoute('app_home');
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form,
        ]);
    }

    #[Route('/verify/email', name: 'app_verify_email')]
    public function verifyUserEmail(
        Request $request,
        EntityManagerInterface $entityManager,
        Security $security,
    ): Response {
        $id = $request->query->get('id');

        if ($id === null) {
            $this->addFlash(
                'error',
                'Le lien de vérification est invalide.'
            );

            return $this->redirectToRoute('app_register');
        }

        $user = $entityManager
            ->getRepository(User::class)
            ->find($id);

        if (!$user instanceof User) {
            $this->addFlash(
                'error',
                'Utilisateur introuvable.'
            );

            return $this->redirectToRoute('app_register');
        }

        try {
            $this->emailVerifier->handleEmailConfirmation(
                $request,
                $user
            );
        } catch (VerifyEmailExceptionInterface $exception) {
            $this->addFlash(
                'error',
                $exception->getReason()
            );

            return $this->redirectToRoute('app_register');
        }

        /*
         * Le bundle VerifyEmail passe normalement isVerified à true.
         * On le persiste explicitement avant la connexion.
         */
        $user->setIsVerified(true);

        $entityManager->flush();

        /*
         * Connexion automatique de l'utilisateur après
         * confirmation de son adresse e-mail.
         */
        $security->login($user);

        $this->addFlash(
            'success',
            'Votre adresse e-mail a été vérifiée. Vous êtes maintenant connecté.'
        );

        return $this->redirectToRoute('app_home');
    }
}