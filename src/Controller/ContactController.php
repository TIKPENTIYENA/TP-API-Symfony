<?php

namespace App\Controller;

use App\Entity\Contact;
use App\Repository\ContactRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class ContactController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        private ContactRepository $repository,
        private ValidatorInterface $validator,
    ) {
    }

    #[Route('/contact', name: 'contact_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = $this->validatedPayload($request, $errorResponse);
        if ($errorResponse) {
            return $errorResponse;
        }

        // Rate limit : 1 contact par email par minute
        $oneMinuteAgo = new \DateTimeImmutable('-1 minute');
        if ($this->repository->existsCreatedSince($data['email'], $oneMinuteAgo)) {
            return $this->error('Too many requests: a contact with this email was already created less than a minute ago.', Response::HTTP_TOO_MANY_REQUESTS);
        }

        $contact = (new Contact())
            ->setEmail($data['email'])
            ->setObject($data['object'])
            ->setContent($data['content']);

        $this->em->persist($contact);
        $this->em->flush();

        return $this->json($contact->toArray(), Response::HTTP_CREATED);
    }

    #[Route('/contact/{id}', name: 'contact_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $contact = $this->repository->find($id);
        if (!$contact) {
            return $this->error("Contact $id not found.", Response::HTTP_NOT_FOUND);
        }

        return $this->json($contact->toArray());
    }

    #[Route('/contact/{id}', name: 'contact_update', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $contact = $this->repository->find($id);
        if (!$contact) {
            return $this->error("Contact $id not found.", Response::HTTP_NOT_FOUND);
        }

        $data = $this->validatedPayload($request, $errorResponse);
        if ($errorResponse) {
            return $errorResponse;
        }

        $contact
            ->setEmail($data['email'])
            ->setObject($data['object'])
            ->setContent($data['content']);

        $this->em->flush();

        return $this->json($contact->toArray());
    }

    private function validatedPayload(Request $request, ?JsonResponse &$errorResponse): ?array
    {
        $errorResponse = null;

        try {
            $data = json_decode($request->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            $errorResponse = $this->error('Invalid JSON payload.', Response::HTTP_BAD_REQUEST);
            return null;
        }

        if (!is_array($data)) {
            $errorResponse = $this->error('Payload must be a JSON object.', Response::HTTP_BAD_REQUEST);
            return null;
        }

        $constraint = new Assert\Collection(
            fields: [
                'email' => [
                    new Assert\NotNull(),
                    new Assert\Type('string'),
                    new Assert\Email(),
                    new Assert\Length(max: 254),
                ],
                'object' => [
                    new Assert\NotNull(),
                    new Assert\Type('string'),
                    new Assert\Length(min: 10, max: 50),
                ],
                'content' => [
                    new Assert\NotNull(),
                    new Assert\Type('string'),
                    new Assert\Length(min: 10, max: 5000),
                ],
            ],
            allowExtraFields: false,
        );

        $violations = $this->validator->validate($data, $constraint);

        if (count($violations) > 0) {
            $details = [];
            foreach ($violations as $violation) {
                $field = trim($violation->getPropertyPath(), '[]');
                $details[$field][] = $violation->getMessage();
            }
            $errorResponse = new JsonResponse(
                ['error' => 'Validation failed.', 'violations' => $details],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
            return null;
        }

        return $data;
    }

    private function error(string $message, int $status): JsonResponse
    {
        return new JsonResponse(['error' => $message], $status);
    }
}