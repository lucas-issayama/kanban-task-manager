<?php

namespace App\Controller;

use App\Entity\BoardColumn;
use App\Entity\Task;
use App\Security\Voter\TaskVoter;
use App\Security\Voter\BoardVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
class TaskApiController extends AbstractController
{
    #[Route('/task/{id}/move', name: 'api_task_move', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function move(Task $task, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $this->denyAccessUnlessGranted(TaskVoter::EDIT, $task);

        $data = json_decode($request->getContent(), true);
        $columnId = $data['columnId'] ?? null;
        $position = $data['position'] ?? 0;

        if (!$columnId) {
            return new JsonResponse(['error' => 'columnId is required'], 400);
        }

        $targetColumn = $em->getRepository(BoardColumn::class)->find($columnId);
        if (!$targetColumn) {
            return new JsonResponse(['error' => 'Column not found'], 404);
        }

        $this->denyAccessUnlessGranted(BoardVoter::EDIT, $targetColumn->getBoard());

        // Remove from old column and update positions
        $oldColumn = $task->getColumn();
        $oldColumn->removeTask($task);

        // Reindex old column positions
        $i = 0;
        foreach ($oldColumn->getTasks() as $t) {
            $t->setPosition($i++);
        }

        // Set new column and position
        $task->setColumn($targetColumn);
        $task->setPosition($position);
        $task->setUpdatedAt(new \DateTimeImmutable());

        // Shift tasks in the target column
        foreach ($targetColumn->getTasks() as $t) {
            if ($t !== $task && $t->getPosition() >= $position) {
                $t->setPosition($t->getPosition() + 1);
            }
        }

        $targetColumn->addTask($task);
        $em->flush();

        return new JsonResponse(['success' => true]);
    }

    #[Route('/column/{id}/reorder', name: 'api_column_reorder', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function reorder(BoardColumn $column, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $this->denyAccessUnlessGranted(BoardVoter::EDIT, $column->getBoard());

        $data = json_decode($request->getContent(), true);
        $taskIds = $data['taskIds'] ?? [];

        $tasks = [];
        foreach ($column->getTasks() as $task) {
            $tasks[$task->getId()] = $task;
        }

        $position = 0;
        foreach ($taskIds as $taskId) {
            if (isset($tasks[$taskId])) {
                $tasks[$taskId]->setPosition($position++);
            }
        }

        $em->flush();

        return new JsonResponse(['success' => true]);
    }
}
