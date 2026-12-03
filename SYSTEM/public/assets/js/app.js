(function () {
    'use strict';

    var chartCanvas = document.getElementById('taskStatusChart');
    if (chartCanvas && window.Chart) {
        new Chart(chartCanvas, {
            type: 'doughnut',
            data: {
                labels: ['Finished', 'In progress', 'Not started'],
                datasets: [{
                    data: window.taskTandemChart || [0, 0, 0],
                    backgroundColor: ['#3a8a54', '#5f94e7', '#efa956'],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                cutout: '75%',
                maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { enabled: true } }
            }
        });
    }

    var memberPicker = document.getElementById('memberPicker');
    var workFields = document.getElementById('assignedWorkFields');
    var addTaskMember = document.querySelector('.add-task-member');
    if (memberPicker && workFields && addTaskMember) {
        var submitTask = document.getElementById('createTaskSubmit');

        function updateSubmitState() {
            if (submitTask) {
                submitTask.disabled = !workFields.querySelector('[data-task-member]');
            }
        }

        function updateMemberOptions() {
            var assigned = {};
            workFields.querySelectorAll('[data-task-member]').forEach(function (row) {
                assigned[row.dataset.taskMember] = true;
            });
            Array.prototype.forEach.call(memberPicker.options, function (option) {
                if (option.value) {
                    option.hidden = Boolean(assigned[option.value]);
                }
            });
        }

        addTaskMember.addEventListener('click', function () {
            var option = memberPicker.options[memberPicker.selectedIndex];
            if (!option || !option.value || workFields.querySelector('[data-task-member="' + option.value + '"]')) {
                return;
            }

            var row = document.createElement('div');
            row.className = 'assigned-work-row task-assignment-row';
            row.dataset.taskMember = option.value;

            var memberId = document.createElement('input');
            memberId.type = 'hidden';
            memberId.name = 'member_ids[]';
            memberId.value = option.value;

            var name = document.createElement('span');
            name.className = 'assigned-member-name';
            name.textContent = option.dataset.name;

            var work = document.createElement('textarea');
            work.className = 'form-control';
            work.name = 'assigned_work[' + option.value + ']';
            work.rows = 2;
            work.maxLength = 5000;
            work.required = true;
            work.placeholder = 'What will ' + option.dataset.name + ' work on?';

            var remove = document.createElement('button');
            remove.className = 'remove-task-member';
            remove.type = 'button';
            remove.setAttribute('aria-label', 'Remove ' + option.dataset.name);
            remove.innerHTML = '<i class="bi bi-x-lg"></i>';

            row.appendChild(memberId);
            row.appendChild(name);
            row.appendChild(work);
            row.appendChild(remove);

            var hint = workFields.querySelector('[data-member-hint]');
            if (hint) {
                hint.remove();
            }
            workFields.appendChild(row);
            memberPicker.value = '';
            updateMemberOptions();
            updateSubmitState();
        });

        workFields.addEventListener('click', function (event) {
            var removeButton = event.target.closest('.remove-task-member');
            if (!removeButton) {
                return;
            }
            removeButton.closest('[data-task-member]').remove();
            if (!workFields.querySelector('[data-task-member]')) {
                var hint = document.createElement('p');
                hint.className = 'form-hint';
                hint.dataset.memberHint = '';
                hint.textContent = 'Add registered members above, then enter the work assigned to each person.';
                workFields.appendChild(hint);
            }
            updateMemberOptions();
            updateSubmitState();
        });

        updateMemberOptions();
        updateSubmitState();
    }

    document.querySelectorAll('.add-member-button').forEach(function (button) {
        button.addEventListener('click', function () {
            var container = button.closest('.modal-body');
            var select = container.querySelector('.add-member-select');
            var option = select.options[select.selectedIndex];
            if (!option || !option.value) {
                return;
            }
            var list = container.querySelector('.edit-assignment-list');
            if (list.querySelector('[value="' + option.value + '"]')) {
                return;
            }
            var row = document.createElement('div');
            row.className = 'assignment-edit-row';
            row.setAttribute('data-assignment-row', '');
            var checkbox = document.createElement('input');
            checkbox.className = 'form-check-input';
            checkbox.type = 'checkbox';
            checkbox.name = 'member_ids[]';
            checkbox.value = option.value;
            checkbox.checked = true;
            var name = document.createElement('span');
            name.className = 'assignment-member';
            name.textContent = option.dataset.name;
            var work = document.createElement('textarea');
            work.className = 'form-control';
            work.name = 'assigned_work[' + option.value + ']';
            work.rows = 1;
            work.placeholder = 'Describe their part';
            var remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'remove-assignment';
            remove.setAttribute('aria-label', 'Remove member');
            remove.innerHTML = '<i class="bi bi-x-lg"></i>';
            row.appendChild(checkbox);
            row.appendChild(name);
            row.appendChild(work);
            row.appendChild(remove);
            list.appendChild(row);
            select.value = '';
        });
    });

    document.addEventListener('click', function (event) {
        var removeButton = event.target.closest('.remove-assignment');
        if (removeButton) {
            removeButton.closest('[data-assignment-row]').remove();
        }
    });

    var submissionInput = document.getElementById('submissionFiles');
    var submissionList = document.getElementById('submissionFileList');
    if (submissionInput && submissionList) {
        submissionInput.addEventListener('change', function () {
            submissionList.innerHTML = '';
            submissionInput.setCustomValidity(submissionInput.files.length > 20 ? 'Select no more than 20 files at a time.' : '');
            Array.prototype.forEach.call(submissionInput.files, function (file) {
                var item = document.createElement('div');
                item.className = 'submission-selected-file';
                var name = document.createElement('span');
                name.textContent = file.name;
                var size = document.createElement('small');
                size.textContent = file.size < 1024 * 1024 * 1024
                    ? (file.size / (1024 * 1024)).toFixed(1) + ' MB'
                    : (file.size / (1024 * 1024 * 1024)).toFixed(2) + ' GB';
                item.appendChild(name);
                item.appendChild(size);
                submissionList.appendChild(item);
            });
        });
    }
})();
