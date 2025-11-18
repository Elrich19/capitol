<?php

namespace App\Controller;

use App\Entity\Booking;
use App\Entity\Studio;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/bookings')]
class BookingController extends AbstractController
{
    #[Route('', name: 'bookings_index', methods: ['GET'])]
    public function index(EntityManagerInterface $em, Request $request): JsonResponse
    {
        $status = $request->query->get('status');

        if ($status) {
            $bookings = $em->getRepository(Booking::class)->findByStatus($status);
        } else {
            $bookings = $em->getRepository(Booking::class)->findAll();
        }

        $data = array_map(function (Booking $booking) {
            return $this->serializeBooking($booking);
        }, $bookings);

        return $this->json($data);
    }

    #[Route('/{id}', name: 'bookings_show', methods: ['GET'])]
    public function show(int $id, EntityManagerInterface $em): JsonResponse
    {
        $booking = $em->getRepository(Booking::class)->find($id);

        if (!$booking) {
            return $this->json(['message' => 'Booking not found'], Response::HTTP_NOT_FOUND);
        }

        return $this->json($this->serializeBooking($booking));
    }

    #[Route('', name: 'bookings_create', methods: ['POST'])]
    public function create(
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        // Validate required fields
        $requiredFields = ['studioId', 'clientName', 'clientEmail', 'clientPhone', 'date', 'time', 'duration', 'totalPrice'];
        foreach ($requiredFields as $field) {
            if (!isset($data[$field])) {
                return $this->json(['message' => "Field '$field' is required"], Response::HTTP_BAD_REQUEST);
            }
        }

        $studio = $em->getRepository(Studio::class)->find($data['studioId']);

        if (!$studio) {
            return $this->json(['message' => 'Studio not found'], Response::HTTP_NOT_FOUND);
        }

        $booking = new Booking();
        $booking->setStudio($studio);
        $booking->setClientName($data['clientName']);
        $booking->setClientEmail($data['clientEmail']);
        $booking->setClientPhone($data['clientPhone']);
        $booking->setDate(new \DateTime($data['date']));
        $booking->setTime(new \DateTime($data['time']));
        $booking->setDuration((int)$data['duration']);
        $booking->setTotalPrice($data['totalPrice']);
        $booking->setStatus($data['status'] ?? 'En attente');

        $errors = $validator->validate($booking);

        if (count($errors) > 0) {
            return $this->json(['errors' => (string) $errors], Response::HTTP_BAD_REQUEST);
        }

        $em->persist($booking);
        $em->flush();

        return $this->json($this->serializeBooking($booking), Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'bookings_update', methods: ['PUT', 'PATCH'])]
    public function update(
        int $id,
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse {
        $booking = $em->getRepository(Booking::class)->find($id);

        if (!$booking) {
            return $this->json(['message' => 'Booking not found'], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);

        if (isset($data['status'])) {
            $booking->setStatus($data['status']);
        }

        if (isset($data['date'])) {
            $booking->setDate(new \DateTime($data['date']));
        }

        if (isset($data['time'])) {
            $booking->setTime(new \DateTime($data['time']));
        }

        $em->flush();

        return $this->json($this->serializeBooking($booking));
    }

    #[Route('/{id}', name: 'bookings_delete', methods: ['DELETE'])]
    public function delete(int $id, EntityManagerInterface $em): JsonResponse
    {
        $booking = $em->getRepository(Booking::class)->find($id);

        if (!$booking) {
            return $this->json(['message' => 'Booking not found'], Response::HTTP_NOT_FOUND);
        }

        $em->remove($booking);
        $em->flush();

        return $this->json(['message' => 'Booking deleted successfully']);
    }

    private function serializeBooking(Booking $booking): array
    {
        return [
            'id' => $booking->getId(),
            'studio' => [
                'id' => $booking->getStudio()->getId(),
                'name' => $booking->getStudio()->getName(),
            ],
            'clientName' => $booking->getClientName(),
            'clientEmail' => $booking->getClientEmail(),
            'clientPhone' => $booking->getClientPhone(),
            'date' => $booking->getDate()->format('Y-m-d'),
            'time' => $booking->getTime()->format('H:i'),
            'duration' => $booking->getDuration(),
            'status' => $booking->getStatus(),
            'totalPrice' => $booking->getTotalPrice(),
            'createdAt' => $booking->getCreatedAt()->format('Y-m-d H:i:s'),
        ];
    }
}
