<?php

namespace App\Controller;

use App\Entity\Board;
use App\Entity\BoardColumn;
use App\Form\BoardType;
use App\Security\Voter\BoardVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/board')]
class BoardController extends AbstractController
{
    #[Route('/new', name: 'app_board_new')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $board = new Board();
        $form = $this->createForm(BoardType::class, $board);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $board->setOwner($this->getUser());

            $defaults = [
                ['name' => 'To Do', 'color' => '#6b7280', 'position' => 0],
                ['name' => 'In Progress', 'color' => '#3b82f6', 'position' => 1],
                ['name' => 'Done', 'color' => '#22c55e', 'position' => 2],
            ];

            foreach ($defaults as $def) {
                $col = new BoardColumn();
                $col->setName($def['name']);
                $col->setColor($def['color']);
                $col->setPosition($def['position']);
                $board->addColumn($col);
            }

            $em->persist($board);
            $em->flush();

            $this->addFlash('success', 'Board created!');

            return $this->redirectToRoute('app_board_show', ['id' => $board->getId()]);
        }

        return $this->render('board/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_board_show', requirements: ['id' => '\d+'])]
    public function show(Board $board): Response
    {
        $this->denyAccessUnlessGranted(BoardVoter::VIEW, $board);

        return $this->render('board/show.html.twig', [
            'board' => $board,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_board_edit', requirements: ['id' => '\d+'])]
    public function edit(Request $request, Board $board, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted(BoardVoter::EDIT, $board);

        $form = $this->createForm(BoardType::class, $board);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $board->setUpdatedAt(new \DateTimeImmutable());
            $em->flush();

            $this->addFlash('success', 'Board updated!');

            return $this->redirectToRoute('app_board_show', ['id' => $board->getId()]);
        }

        return $this->render('board/edit.html.twig', [
            'board' => $board,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_board_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Request $request, Board $board, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted(BoardVoter::DELETE, $board);

        if ($this->isCsrfTokenValid('delete-board-' . $board->getId(), $request->request->get('_token'))) {
            $em->remove($board);
            $em->flush();
            $this->addFlash('success', 'Board deleted.');
        }

        return $this->redirectToRoute('app_dashboard');
    }
}
