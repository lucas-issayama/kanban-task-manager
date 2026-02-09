<?php

namespace App\DataFixtures;

use App\Entity\Board;
use App\Entity\BoardColumn;
use App\Entity\Task;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher,
    ) {}

    public function load(ObjectManager $manager): void
    {
        // Create demo user
        $user = new User();
        $user->setEmail('demo@example.com');
        $user->setDisplayName('Demo User');
        $user->setPassword($this->passwordHasher->hashPassword($user, 'demo1234'));
        $manager->persist($user);

        // Create board
        $board = new Board();
        $board->setName('My First Project');
        $board->setDescription('A sample Kanban board to get started');
        $board->setOwner($user);

        // Columns
        $todo = new BoardColumn();
        $todo->setName('To Do');
        $todo->setColor('#6b7280');
        $todo->setPosition(0);
        $board->addColumn($todo);

        $inProgress = new BoardColumn();
        $inProgress->setName('In Progress');
        $inProgress->setColor('#3b82f6');
        $inProgress->setPosition(1);
        $board->addColumn($inProgress);

        $done = new BoardColumn();
        $done->setName('Done');
        $done->setColor('#22c55e');
        $done->setPosition(2);
        $board->addColumn($done);

        // Tasks in To Do
        $tasks = [
            ['title' => 'Set up project repository', 'priority' => Task::PRIORITY_HIGH, 'column' => $todo, 'pos' => 0],
            ['title' => 'Design database schema', 'priority' => Task::PRIORITY_MEDIUM, 'column' => $todo, 'pos' => 1],
            ['title' => 'Write API documentation', 'priority' => Task::PRIORITY_LOW, 'column' => $todo, 'pos' => 2],
            ['title' => 'Implement authentication', 'priority' => Task::PRIORITY_URGENT, 'column' => $inProgress, 'pos' => 0, 'desc' => 'Login, registration, and password reset'],
            ['title' => 'Create dashboard layout', 'priority' => Task::PRIORITY_MEDIUM, 'column' => $inProgress, 'pos' => 1],
            ['title' => 'Initial project setup', 'priority' => Task::PRIORITY_LOW, 'column' => $done, 'pos' => 0],
        ];

        foreach ($tasks as $data) {
            $task = new Task();
            $task->setTitle($data['title']);
            $task->setPriority($data['priority']);
            $task->setPosition($data['pos']);
            if (isset($data['desc'])) {
                $task->setDescription($data['desc']);
            }
            $data['column']->addTask($task);
        }

        $manager->persist($board);
        $manager->flush();
    }
}
