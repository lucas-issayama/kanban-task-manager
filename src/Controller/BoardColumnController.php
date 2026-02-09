<?php

namespace App\Controller;

use App\Entity\Board;
use App\Entity\BoardColumn;
use App\Form\BoardColumnType;
use App\Repository\BoardColumnRepository;
use App\Security\Voter\BoardVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/board/{boardId}/column')]
class BoardColumnController extends AbstractController
{
    #[Route('/new', name: 'app_column_new')]
    public function new(
        int $boardId,
        Request $request,
        EntityManagerInterface $em,
        BoardColumnRepository $columnRepo,
    ): Response {
        $board = $em->getRepository(Board::class)->find($boardId);
        if (!$board) {
            throw $this->createNotFoundException();
        }
        $this->denyAccessUnlessGranted(BoardVoter::EDIT, $board);

        $column = new BoardColumn();
        $form = $this->createForm(BoardColumnType::class, $column);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $column->setPosition($columnRepo->findMaxPosition($board) + 1);
            $board->addColumn($column);
            $board->setUpdatedAt(new \DateTimeImmutable());
            $em->flush();

            $this->addFlash('success', 'Column added!');

            return $this->redirectToRoute('app_board_show', ['id' => $board->getId()]);
        }

        return $this->render('board_column/new.html.twig', [
            'board' => $board,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_column_edit', requirements: ['id' => '\d+'])]
    public function edit(
        int $boardId,
        BoardColumn $column,
        Request $request,
        EntityManagerInterface $em,
    ): Response {
        $board = $column->getBoard();
        if (!$board || $board->getId() !== $boardId) {
            throw $this->createNotFoundException();
        }
        $this->denyAccessUnlessGranted(BoardVoter::EDIT, $board);

        $form = $this->createForm(BoardColumnType::class, $column);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $board->setUpdatedAt(new \DateTimeImmutable());
            $em->flush();

            $this->addFlash('success', 'Column updated!');

            return $this->redirectToRoute('app_board_show', ['id' => $board->getId()]);
        }

        return $this->render('board_column/edit.html.twig', [
            'board' => $board,
            'column' => $column,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_column_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(
        int $boardId,
        BoardColumn $column,
        Request $request,
        EntityManagerInterface $em,
    ): Response {
        $board = $column->getBoard();
        if (!$board || $board->getId() !== $boardId) {
            throw $this->createNotFoundException();
        }
        $this->denyAccessUnlessGranted(BoardVoter::DELETE, $board);

        if ($this->isCsrfTokenValid('delete-column-' . $column->getId(), $request->request->get('_token'))) {
            $board->removeColumn($column);
            $board->setUpdatedAt(new \DateTimeImmutable());
            $em->flush();
            $this->addFlash('success', 'Column deleted.');
        }

        return $this->redirectToRoute('app_board_show', ['id' => $board->getId()]);
    }
}
