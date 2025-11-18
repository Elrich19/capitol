<?php

namespace App\Controller;

use App\Entity\ContactMessage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/contact-messages')]
class ContactMessageController extends AbstractController
{
    #[Route('', name: 'contact_messages_index', methods: ['GET'])]
    public function index(EntityManagerInterface $em): JsonResponse
    {
        $messages = $em->getRepository(ContactMessage::class)->findAll();

        $data = array_map(function (ContactMessage $message) {
            return $this->serializeMessage($message);
        }, $messages);

        return $this->json($data);
    }

    #[Route('/unread', name: 'contact_messages_unread', methods: ['GET'])]
    public function unread(EntityManagerInterface $em): JsonResponse
    {
        $messages = $em->getRepository(ContactMessage::class)->findUnread();

        $data = array_map(function (ContactMessage $message) {
            return $this->serializeMessage($message);
        }, $messages);

        return $this->json($data);
    }

    #[Route('/{id}', name: 'contact_messages_show', methods: ['GET'])]
    public function show(int $id, EntityManagerInterface $em): JsonResponse
    {
        $message = $em->getRepository(ContactMessage::class)->find($id);

        if (!$message) {
            return $this->json(['message' => 'Message not found'], Response::HTTP_NOT_FOUND);
        }

        return $this->json($this->serializeMessage($message));
    }

    #[Route('', name: 'contact_messages_create', methods: ['POST'])]
    public function create(
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        $message = new ContactMessage();
        $message->setName($data['name']);
        $message->setEmail($data['email']);
        $message->setPhone($data['phone'] ?? null);
        $message->setMessage($data['message']);

        $errors = $validator->validate($message);

        if (count($errors) > 0) {
            return $this->json(['errors' => (string) $errors], Response::HTTP_BAD_REQUEST);
        }

        $em->persist($message);
        $em->flush();

        return $this->json($this->serializeMessage($message), Response::HTTP_CREATED);
    }

    #[Route('/{id}/read', name: 'contact_messages_mark_read', methods: ['PATCH'])]
    public function markAsRead(int $id, EntityManagerInterface $em): JsonResponse
    {
        $message = $em->getRepository(ContactMessage::class)->find($id);

        if (!$message) {
            return $this->json(['message' => 'Message not found'], Response::HTTP_NOT_FOUND);
        }

        $message->setIsRead(true);
        $em->flush();

        return $this->json($this->serializeMessage($message));
    }

    #[Route('/{id}', name: 'contact_messages_delete', methods: ['DELETE'])]
    public function delete(int $id, EntityManagerInterface $em): JsonResponse
    {
        $message = $em->getRepository(ContactMessage::class)->find($id);

        if (!$message) {
            return $this->json(['message' => 'Message not found'], Response::HTTP_NOT_FOUND);
        }

        $em->remove($message);
        $em->flush();

        return $this->json(['message' => 'Message deleted successfully']);
    }

    private function serializeMessage(ContactMessage $message): array
    {
        return [
            'id' => $message->getId(),
            'name' => $message->getName(),
            'email' => $message->getEmail(),
            'phone' => $message->getPhone(),
            'message' => $message->getMessage(),
            'isRead' => $message->isIsRead(),
            'createdAt' => $message->getCreatedAt()->format('Y-m-d H:i:s'),
        ];
    }
}
