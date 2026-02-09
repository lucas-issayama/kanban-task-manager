import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['column', 'taskList', 'task'];

    connect() {
        this.taskTargets.forEach(task => {
            task.addEventListener('dragstart', this.onDragStart.bind(this));
            task.addEventListener('dragend', this.onDragEnd.bind(this));
        });

        this.taskListTargets.forEach(list => {
            list.addEventListener('dragover', this.onDragOver.bind(this));
            list.addEventListener('dragenter', this.onDragEnter.bind(this));
            list.addEventListener('dragleave', this.onDragLeave.bind(this));
            list.addEventListener('drop', this.onDrop.bind(this));
        });
    }

    onDragStart(event) {
        const task = event.currentTarget;
        event.dataTransfer.setData('text/plain', task.dataset.taskId);
        event.dataTransfer.effectAllowed = 'move';
        requestAnimationFrame(() => task.classList.add('dragging'));
    }

    onDragEnd(event) {
        event.currentTarget.classList.remove('dragging');
        this.taskListTargets.forEach(list => list.classList.remove('drag-over'));
        document.querySelectorAll('.drop-placeholder').forEach(el => el.remove());
    }

    onDragOver(event) {
        event.preventDefault();
        event.dataTransfer.dropEffect = 'move';

        const list = event.currentTarget;
        const afterElement = this.getDragAfterElement(list, event.clientY);

        document.querySelectorAll('.drop-placeholder').forEach(el => el.remove());

        const placeholder = document.createElement('div');
        placeholder.classList.add('drop-placeholder');

        if (afterElement) {
            list.insertBefore(placeholder, afterElement);
        } else {
            list.appendChild(placeholder);
        }
    }

    onDragEnter(event) {
        event.preventDefault();
        event.currentTarget.classList.add('drag-over');
    }

    onDragLeave(event) {
        const list = event.currentTarget;
        if (!list.contains(event.relatedTarget)) {
            list.classList.remove('drag-over');
            list.querySelectorAll('.drop-placeholder').forEach(el => el.remove());
        }
    }

    onDrop(event) {
        event.preventDefault();
        const list = event.currentTarget;
        list.classList.remove('drag-over');
        document.querySelectorAll('.drop-placeholder').forEach(el => el.remove());

        const taskId = event.dataTransfer.getData('text/plain');
        const taskElement = document.querySelector(`[data-task-id="${taskId}"]`);
        if (!taskElement) return;

        const targetColumnId = list.dataset.columnId;
        const afterElement = this.getDragAfterElement(list, event.clientY);

        if (afterElement) {
            list.insertBefore(taskElement, afterElement);
        } else {
            list.appendChild(taskElement);
        }

        // Calculate new position
        const taskIds = Array.from(list.querySelectorAll('[data-task-id]'))
            .map(el => parseInt(el.dataset.taskId));
        const position = taskIds.indexOf(parseInt(taskId));

        // POST to move API
        fetch(`/api/task/${taskId}/move`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                columnId: parseInt(targetColumnId),
                position: position,
            }),
        }).then(response => {
            if (!response.ok) {
                window.location.reload();
            }
        }).catch(() => {
            window.location.reload();
        });

        // Reorder the target column
        fetch(`/api/column/${targetColumnId}/reorder`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ taskIds }),
        });
    }

    getDragAfterElement(list, y) {
        const draggables = [...list.querySelectorAll('[data-task-id]:not(.dragging)')];

        return draggables.reduce((closest, child) => {
            const box = child.getBoundingClientRect();
            const offset = y - box.top - box.height / 2;
            if (offset < 0 && offset > closest.offset) {
                return { offset: offset, element: child };
            } else {
                return closest;
            }
        }, { offset: Number.NEGATIVE_INFINITY }).element;
    }
}
