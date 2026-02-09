<?php

namespace App\Controller;

use App\Entity\BoardColumn;
use App\Entity\Task;
use App\Form\TaskType;
use App\Repository\TaskRepository;
use App\Security\Voter\BoardVoter;
use App\Security\Voter\TaskVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class TaskController extends AbstractController
{
    #[Route('/column/{columnId}/task/new', name: 'app_task_new')]
    public function new(
        int $columnId,
        Request $request,
        EntityManagerInterface $em,
        TaskRepository $taskRepo,
    ): Response {
        $column = $em->getRepository(BoardColumn::class)->find($columnId);
        if (!$column) {
            throw $this->createNotFoundException();
        }
        $board = $column->getBoard();
        $this->denyAccessUnlessGranted(BoardVoter::EDIT, $board);

        $task = new Task();
        $form = $this->createForm(TaskType::class, $task);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $task->setPosition($taskRepo->findMaxPosition($column) + 1);
            $column->addTask($task);
            $board->setUpdatedAt(new \DateTimeImmutable());
            $em->flush();

            $this->addFlash('success', 'Task created!');

            return $this->redirectToRoute('app_board_show', ['id' => $board->getId()]);
        }

        return $this->render('task/new.html.twig', [
            'board' => $board,
            'column' => $column,
            'form' => $form,
        ]);
    }

    #[Route('/task/{id}/edit', name: 'app_task_edit', requirements: ['id' => '\d+'])]
    public function edit(Task $task, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted(TaskVoter::EDIT, $task);

        $board = $task->getColumn()->getBoard();
        $form = $this->createForm(TaskType::class, $task);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $task->setUpdatedAt(new \DateTimeImmutable());
            $board->setUpdatedAt(new \DateTimeImmutable());
            $em->flush();

            $this->addFlash('success', 'Task updated!');

            return $this->redirectToRoute('app_board_show', ['id' => $board->getId()]);
        }

        return $this->render('task/edit.html.twig', [
            'task' => $task,
            'board' => $board,
            'form' => $form,
        ]);
    }

    #[Route('/task/{id}/delete', name: 'app_task_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Task $task, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted(TaskVoter::DELETE, $task);

        $board = $task->getColumn()->getBoard();

        if ($this->isCsrfTokenValid('delete-task-' . $task->getId(), $request->request->get('_token'))) {
            $em->remove($task);
            $board->setUpdatedAt(new \DateTimeImmutable());
            $em->flush();
            $this->addFlash('success', 'Task deleted.');
        }

        return $this->redirectToRoute('app_board_show', ['id' => $board->getId()]);
    }
}
