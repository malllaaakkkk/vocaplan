(() => {
    const root = document.getElementById('appRoot');
    if (!root) {
        return;
    }

    const state = {
        csrf: root.dataset.csrf,
        selectedDate: todayString(),
        user: null,
        planner: null,
        journal: null,
        tasks: [],
        categories: [],
        priorities: [],
        themes: [],
        weeklySummary: [],
        notifications: [],
        timers: new Map(),
        chart: null,
        calendar: null,
        recognition: null,
        journalRecorder: null,
        journalRecording: false,
        journalRecordingBase: '',
        journalFinalTranscript: '',
        listening: false,
        activeView: 'planner',
        voiceDockTimer: null,
    };

    const $ = (selector, scope = document) => scope.querySelector(selector);
    const $$ = (selector, scope = document) => Array.from(scope.querySelectorAll(selector));

    function todayString() {
        const now = new Date();
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const day = String(now.getDate()).padStart(2, '0');
        return `${now.getFullYear()}-${month}-${day}`;
    }

    function formatDate(date) {
        return new Intl.DateTimeFormat('en', {
            weekday: 'long',
            month: 'long',
            day: 'numeric',
            year: 'numeric',
        }).format(new Date(`${date}T12:00:00`));
    }

    function selectedDateState(date = state.selectedDate) {
        if (date === todayString()) {
            return 'today';
        }
        return date < todayString() ? 'past' : 'future';
    }

    function isSelectedDateToday() {
        return selectedDateState() === 'today';
    }

    function isPastDate(date = state.selectedDate) {
        return selectedDateState(date) === 'past';
    }

    function canCreateTasksForDate(date = state.selectedDate) {
        return !isPastDate(date);
    }

    function notifyPastCreateBlocked() {
        notify('Past days are history. Create tasks for today or a future day.');
    }

    function selectedDateLabel(date = state.selectedDate) {
        const value = selectedDateState(date);
        return value === 'today' ? 'Today' : value === 'past' ? 'Past day' : 'Future day';
    }

    function taskBelongsToSelectedDate(task) {
        return !task?.planner_date || task.planner_date === state.selectedDate;
    }

    function upsertTaskInState(task) {
        if (!taskBelongsToSelectedDate(task)) {
            state.tasks = state.tasks.filter((item) => Number(item.id) !== Number(task.id));
            return;
        }
        const exists = state.tasks.some((item) => Number(item.id) === Number(task.id));
        state.tasks = exists
            ? state.tasks.map((item) => Number(item.id) === Number(task.id) ? task : item)
            : [...state.tasks, task];
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    async function api(path, options = {}) {
        const headers = {
            Accept: 'application/json',
            'X-CSRF-TOKEN': state.csrf,
            ...(options.headers || {}),
        };

        if (!(options.body instanceof FormData)) {
            headers['Content-Type'] = 'application/json';
        }

        const response = await fetch(path, { ...options, headers });
        if (response.status === 401) {
            window.location.href = '/login';
            return {};
        }
        if (response.status === 403) {
            window.location.href = '/verify-email';
            return {};
        }

        const payload = await response.json().catch(() => ({}));
        if (!response.ok) {
            throw new Error(payload.message || 'Request failed.');
        }
        return payload;
    }

    async function sendJson(path, method, payload) {
        return api(path, {
            method,
            body: JSON.stringify(payload),
        });
    }

    async function loadDate(date = state.selectedDate) {
        state.selectedDate = date;
        $('#datePicker').value = date;
        const payload = await api(`/api/bootstrap?date=${encodeURIComponent(date)}`);
        state.csrf = payload.csrf || state.csrf;
        state.user = payload.user;
        state.planner = payload.planner;
        state.journal = payload.journal;
        state.tasks = payload.tasks || [];
        state.categories = payload.categories || [];
        state.priorities = payload.priorities || [];
        state.themes = payload.themes || [];
        state.weeklySummary = payload.weekly_summary || [];
        rememberHistory(date);
        render();
        markMissedTasks();
    }

    function render() {
        document.body.dataset.theme = state.user?.theme_slug || 'light';
        $('#todayLabel').textContent = formatDate(state.selectedDate);
        $('#welcomeTitle').textContent = `Welcome, ${state.user?.name || root.dataset.userName}`;
        $('#plannerDateTitle').textContent = formatDate(state.selectedDate);
        renderDateContext();
        renderMetrics();
        renderTaskList();
        renderSelects();
        renderJournal();
        renderProfile();
        renderThemes();
        renderHistory();
        renderCalendar();
        renderChart();
        renderNotifications();
        refreshIcons();
    }


    function renderDateContext() {
        const mode = selectedDateState();
        const badge = $('#dateContextBadge');
        if (badge) {
            badge.textContent = selectedDateLabel();
            badge.className = `date-state-badge ${mode}`;
        }

        const timedTitle = $('#timedTasksTitle');
        if (timedTitle) {
            timedTitle.textContent = mode === 'today' ? 'Upcoming Tasks' : mode === 'past' ? 'Timed Tasks' : 'Scheduled Tasks';
        }
        const createBlocked = mode === 'past';
        const addButton = $('#addTaskButton');
        if (addButton) {
            addButton.disabled = createBlocked;
            addButton.title = createBlocked ? 'Past days are read-only for new tasks.' : 'Add task';
        }

        const convertButton = $('#convertJournalButton');
        if (convertButton) {
            convertButton.disabled = createBlocked;
            convertButton.title = createBlocked ? 'Past days are read-only for new tasks.' : 'Make tasks';
        }

    }
    function renderMetrics() {
        const total = state.tasks.length;
        const done = state.tasks.filter((task) => task.status === 'done').length;
        const remaining = Math.max(total - done, 0);
        const percent = total ? Math.round((done / total) * 100) : 0;
        const doneStudyMinutes = state.tasks
            .filter((task) => task.status === 'done' && task.category_slug === 'study')
            .reduce((sum, task) => sum + Number(task.duration_minutes || 0), 0);
        const categoryCounts = state.tasks.reduce((counts, task) => {
            const name = task.category_name || 'Personal';
            counts[name] = (counts[name] || 0) + 1;
            return counts;
        }, {});
        const activeCategory = Object.entries(categoryCounts).sort((a, b) => b[1] - a[1])[0]?.[0] || '-';

        $('#completionPercent').textContent = `${percent}%`;
        $('#progressFill').style.width = `${percent}%`;
        $('#doneCount').textContent = done;
        $('#remainingCount').textContent = remaining;
        $('#studyHours').textContent = `${(doneStudyMinutes / 60).toFixed(1)}h`;
        $('#activeCategory').textContent = activeCategory;
        $('#completionRate').textContent = `${percent}%`;

        const mode = selectedDateState();
        const now = new Date();
        const timedTasks = state.tasks
            .filter((task) => task.status !== 'done' && task.status !== 'missed' && task.due_time)
            .filter((task) => {
                if (mode !== 'today') {
                    return true;
                }
                return new Date(`${state.selectedDate}T${task.due_time}`) >= now;
            })
            .sort((a, b) => String(a.due_time).localeCompare(String(b.due_time)))
            .slice(0, 3);

        $('#upcomingList').innerHTML = timedTasks.length
            ? timedTasks.map((task) => `<span><b>${escapeHtml(task.due_time.slice(0, 5))}</b>${escapeHtml(task.title)}</span>`).join('')
            : `<span>${mode === 'today' ? 'No upcoming tasks' : 'No timed tasks'}</span>`;
    }

    function renderTaskList() {
        const list = $('#taskList');
        if (!state.tasks.length) {
            list.innerHTML = '<div class="empty-state">No tasks saved for this day.</div>';
            return;
        }

        list.innerHTML = state.tasks.map((task, index) => taskCard(task, index)).join('');
    }

    function taskCard(task, index) {
        const categoryColor = task.category_color || '#64748b';
        const priorityColor = task.priority_color || '#64748b';
        const canUseTimer = isSelectedDateToday();
        const timer = canUseTimer ? getTimer(task) : null;
        const attachments = (task.attachments || []).map(attachmentMarkup).join('');
        const rawStatus = String(task.status || 'pending');
        const statusClass = rawStatus.replace('_', '-');
        const timerMarkup = canUseTimer ? `
                    <div class="timer-strip">
                        <span class="timer-readout" data-timer-readout="${task.id}">${formatSeconds(timer.remaining)}</span>
                        <button class="tiny-button" type="button" data-action="start" data-id="${task.id}">Start</button>
                        <button class="tiny-button" type="button" data-action="pause" data-id="${task.id}">Pause</button>
                        <button class="tiny-button" type="button" data-action="resume" data-id="${task.id}">Resume</button>
                        <button class="tiny-button" type="button" data-action="reset" data-id="${task.id}">Reset</button>
                    </div>` : '';

        return `
            <article class="task-card ${statusClass}" data-task-id="${task.id}">
                <input class="task-check" type="checkbox" data-action="toggle" data-id="${task.id}" ${rawStatus === 'done' ? 'checked' : ''} aria-label="Toggle task">
                <div class="task-main">
                    <div class="task-title">
                        <h3>${index + 1}. ${escapeHtml(task.title)}</h3>
                        <span class="pill" style="background:${escapeHtml(priorityColor)}22;color:${escapeHtml(priorityColor)}">${escapeHtml(task.priority_name || 'Medium')}</span>
                    </div>
                    ${task.description ? `<p class="task-description">${escapeHtml(task.description)}</p>` : ''}
                    <div class="task-meta">
                        <span class="pill" style="background:${escapeHtml(categoryColor)}22;color:${escapeHtml(categoryColor)}">${escapeHtml(task.category_name || 'Personal')}</span>
                        <span class="pill">${Number(task.duration_minutes || 0)} min</span>
                        <span class="pill">${task.due_time ? escapeHtml(task.due_time.slice(0, 5)) : 'Any time'}</span>
                        <span class="pill status-pill status-${statusClass}">${escapeHtml(rawStatus.replace('_', ' '))}</span>
                    </div>
                    ${task.notes ? `<p class="task-notes">${escapeHtml(task.notes)}</p>` : ''}
                    ${task.link_url ? `<p class="task-notes"><a href="${escapeHtml(task.link_url)}" target="_blank" rel="noreferrer">${escapeHtml(task.link_url)}</a></p>` : ''}
                    ${timerMarkup}
                    <div class="attachment-strip">
                        ${attachments}
                        <label class="tiny-button attachment-button" title="Attach image">
                            <i data-lucide="image-plus"></i><span>Image</span>
                            <input hidden class="attachment-input" data-id="${task.id}" type="file" accept="image/*">
                        </label>
                    </div>
                </div>
                <div class="task-actions">
                    <button class="icon-button" type="button" data-action="edit" data-id="${task.id}" title="Edit"><i data-lucide="pencil"></i></button>
                    <button class="icon-button" type="button" data-action="tomorrow" data-id="${task.id}" title="Move to next day"><i data-lucide="calendar-plus"></i></button>
                    <button class="icon-button" type="button" data-action="delete" data-id="${task.id}" title="Delete"><i data-lucide="trash-2"></i></button>
                </div>
            </article>
        `;
    }
    function attachmentMarkup(attachment) {
        if (attachment.type === 'image') {
            return `<img class="attachment-thumb" src="${escapeHtml(attachment.path)}" alt="${escapeHtml(attachment.original_name || 'Attachment')}">`;
        }
        if (attachment.url) {
            return `<a class="pill" href="${escapeHtml(attachment.url)}" target="_blank" rel="noreferrer">Link</a>`;
        }
        return `<span class="pill">${escapeHtml(attachment.note || 'Note')}</span>`;
    }

    function renderSelects() {
        const categoryOptions = state.categories
            .map((category) => `<option value="${category.id}">${escapeHtml(category.name)}</option>`)
            .join('');
        const priorityOptions = state.priorities
            .map((priority) => `<option value="${priority.id}">${escapeHtml(priority.name)}</option>`)
            .join('');

        $('#taskCategory').innerHTML = categoryOptions;
        $('#taskPriority').innerHTML = priorityOptions;
        $('#searchCategory').innerHTML = `<option value="">Category</option>${categoryOptions}`;
        $('#searchPriority').innerHTML = `<option value="">Priority</option>${priorityOptions}`;
    }

    function renderJournal() {
        const body = $('#journalBody');
        if (!state.journalRecording && document.activeElement !== body) {
            body.value = state.journal?.body || '';
        }
        $('#journalMood').value = state.journal?.mood || 'steady';
    }

    function renderProfile() {
        if (!state.user) {
            return;
        }
        const stats = state.user.statistics || {};
        $('#profileName').textContent = state.user.name;
        $('#profileEmail').textContent = state.user.email;
        $('#profileInitial').textContent = state.user.name.charAt(0).toUpperCase();
        $('#profileTotalTasks').textContent = stats.total_tasks || 0;
        $('#profileDoneTasks').textContent = stats.completed_tasks || 0;
        $('#profileStudyHours').textContent = `${Number(stats.study_minutes || 0) / 60}h`;
    }

    function renderThemes() {
        $('#themeGrid').innerHTML = state.themes.map((theme) => `
            <button class="theme-swatch ${Number(state.user?.theme_id) === Number(theme.id) ? 'active' : ''}"
                type="button"
                title="${escapeHtml(theme.name)}"
                data-theme-id="${theme.id}"
                style="background:${escapeHtml(theme.primary_color)}"></button>
        `).join('');
    }

    function renderNotifications() {
        const list = $('#notificationList');
        list.innerHTML = state.notifications.length
            ? state.notifications.slice(0, 4).map((item) => `<span>${escapeHtml(item)}</span>`).join('')
            : '<span>Planner is quiet</span>';
    }

    function renderHistory() {
        const dates = getHistoryDates();
        $('#historyList').innerHTML = dates.length
            ? dates.map((date) => `<button class="history-item" type="button" data-history-date="${date}"><span>${formatDate(date)}</span><b>${date}</b></button>`).join('')
            : '<div class="empty-state">No history opened yet.</div>';
    }

    function renderChart() {
        const canvas = $('#weeklyChart');
        const labels = state.weeklySummary.map((row) => row.planner_date.slice(5));
        const data = state.weeklySummary.map((row) => Number(row.done_minutes || 0) / 60);

        if (window.Chart) {
            if (state.chart) {
                state.chart.destroy();
            }
            state.chart = new Chart(canvas, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [{
                        label: 'Completed hours',
                        data,
                        backgroundColor: getComputedStyle(document.body).getPropertyValue('--accent').trim(),
                        borderRadius: 6,
                    }],
                },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true } },
                },
            });
            return;
        }

        const ctx = canvas.getContext('2d');
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        const max = Math.max(...data, 1);
        data.forEach((value, index) => {
            const width = 32;
            const x = 18 + index * 44;
            const height = (value / max) * 150;
            ctx.fillStyle = '#10a37f';
            ctx.fillRect(x, 180 - height, width, height);
            ctx.fillStyle = '#667085';
            ctx.fillText(labels[index] || '', x, 205);
        });
    }

    function renderCalendar() {
        const mount = $('#calendarMount');
        if (!mount || state.activeView !== 'calendar') {
            return;
        }

        if (window.FullCalendar) {
            if (state.calendar) {
                state.calendar.destroy();
            }

            state.calendar = new FullCalendar.Calendar(mount, {
                initialView: 'dayGridMonth',
                initialDate: state.selectedDate,
                height: 620,
                selectable: true,
                events: state.tasks.map((task) => ({
                    title: task.title,
                    start: state.selectedDate,
                    color: task.priority_color || '#2563eb',
                })),
                dateClick: (info) => {
                    setView('planner');
                    loadDate(info.dateStr);
                },
            });
            state.calendar.render();
            return;
        }

        const start = new Date(`${state.selectedDate}T12:00:00`);
        start.setDate(1);
        const year = start.getFullYear();
        const month = start.getMonth();
        const days = new Date(year, month + 1, 0).getDate();
        let html = '<div class="fallback-calendar">';
        for (let day = 1; day <= days; day += 1) {
            const date = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
            html += `<button class="calendar-day ${date === state.selectedDate ? 'active' : ''}" type="button" data-calendar-date="${date}"><b>${day}</b></button>`;
        }
        html += '</div>';
        mount.innerHTML = html;
    }

    function getTimer(task) {
        if (!state.timers.has(Number(task.id))) {
            const total = Number(task.pomodoro_enabled) ? 25 * 60 : Math.max(5, Number(task.duration_minutes || 30)) * 60;
            state.timers.set(Number(task.id), {
                total,
                remaining: total,
                running: false,
                interval: null,
                mode: 'focus',
                elapsed: Number(task.time_spent_seconds || 0),
            });
        }
        return state.timers.get(Number(task.id));
    }

    function formatSeconds(seconds) {
        const value = Math.max(0, Number(seconds || 0));
        const minutes = Math.floor(value / 60);
        const rest = value % 60;
        return `${String(minutes).padStart(2, '0')}:${String(rest).padStart(2, '0')}`;
    }

    async function startTimer(id) {
        const task = state.tasks.find((item) => Number(item.id) === Number(id));
        if (!task) {
            return;
        }
        const timer = getTimer(task);
        if (timer.running) {
            return;
        }
        timer.running = true;
        if (task.status === 'pending') {
            await updateTask(id, { status: 'in_progress' }, false);
        }
        timer.interval = window.setInterval(() => tickTimer(id), 1000);
    }

    function pauseTimer(id) {
        const timer = state.timers.get(Number(id));
        if (!timer) {
            return;
        }
        clearInterval(timer.interval);
        timer.running = false;
        persistTime(id);
    }

    function resumeTimer(id) {
        const task = state.tasks.find((item) => Number(item.id) === Number(id));
        if (!task) {
            return;
        }
        startTimer(id);
    }

    function resetTimer(id) {
        const task = state.tasks.find((item) => Number(item.id) === Number(id));
        if (!task) {
            return;
        }
        const timer = getTimer(task);
        clearInterval(timer.interval);
        timer.running = false;
        timer.mode = 'focus';
        timer.remaining = Number(task.pomodoro_enabled) ? 25 * 60 : Math.max(5, Number(task.duration_minutes || 30)) * 60;
        updateTimerReadout(id);
    }

    function tickTimer(id) {
        const timer = state.timers.get(Number(id));
        const task = state.tasks.find((item) => Number(item.id) === Number(id));
        if (!timer || !task) {
            return;
        }

        timer.remaining -= 1;
        timer.elapsed += 1;
        updateTimerReadout(id);

        if (timer.remaining > 0) {
            return;
        }

        clearInterval(timer.interval);
        timer.running = false;
        notify(`${task.title} timer finished.`, true);
        persistTime(id);

        if (Number(task.pomodoro_enabled) && timer.mode === 'focus') {
            timer.mode = 'break';
            timer.remaining = 5 * 60;
            notify('Pomodoro break started.', true);
            startTimer(id);
        }
    }

    function updateTimerReadout(id) {
        const readout = $(`[data-timer-readout="${id}"]`);
        const timer = state.timers.get(Number(id));
        if (readout && timer) {
            readout.textContent = formatSeconds(timer.remaining);
        }
    }

    function persistTime(id) {
        const timer = state.timers.get(Number(id));
        if (!timer) {
            return;
        }
        updateTask(id, { time_spent_seconds: timer.elapsed }, false).catch(() => {});
    }

    async function createTask(payload, shouldRender = true) {
        const targetDate = payload.planner_date || state.selectedDate;
        if (!canCreateTasksForDate(targetDate)) {
            throw new Error('Past days are history. Create tasks for today or a future day.');
        }

        const response = await sendJson('/api/tasks', 'POST', payload);
        upsertTaskInState(response.task);
        if (shouldRender) {
            render();
            notify(taskBelongsToSelectedDate(response.task) ? 'Task created.' : `Task created for ${formatDate(response.task.planner_date)}.`);
        }
        return response.task;
    }

    async function createTasksFromAi(transcript) {
        const response = await sendJson('/api/ai/extract-tasks', 'POST', {
            transcript,
            planner_date: state.selectedDate,
        });

        const tasks = response.tasks || [];
        if (!tasks.length) {
            throw new Error('No tasks were extracted.');
        }

        tasks.filter(taskBelongsToSelectedDate).forEach(upsertTaskInState);
        render();
        notify(`${tasks.length} task${tasks.length === 1 ? '' : 's'} created by Gemini.`);
        return tasks;
    }

    async function createTasksLocally(transcript) {
        const payloads = parseSpokenTasks(transcript);
        if (!payloads.length) {
            throw new Error('No tasks were found in this text.');
        }

        const created = [];
        for (const payload of payloads) {
            created.push(await createTask(payload, false));
        }
        render();
        notify(`${created.length} task${created.length === 1 ? '' : 's'} created locally.`);
        return created;
    }

    async function updateTask(id, payload, shouldRender = true) {
        const response = await sendJson(`/api/tasks/${id}`, 'PUT', payload);
        upsertTaskInState(response.task);
        if (shouldRender) {
            render();
        }
        return response.task;
    }

    async function deleteTask(id) {
        await api(`/api/tasks/${id}`, { method: 'DELETE' });
        state.tasks = state.tasks.filter((task) => Number(task.id) !== Number(id));
        render();
        notify('Task deleted.');
    }

    async function moveTomorrow(id) {
        await api(`/api/tasks/${id}/move-tomorrow`, { method: 'POST' });
        state.tasks = state.tasks.filter((task) => Number(task.id) !== Number(id));
        render();
        notify('Task moved to next day.');
    }

    function openTaskDialog(task = null) {
        if (!task && !canCreateTasksForDate()) {
            notifyPastCreateBlocked();
            return;
        }

        renderSelects();
        $('#taskDialogTitle').textContent = task ? 'Edit Task' : 'New Task';
        $('#taskId').value = task?.id || '';
        $('#taskTitle').value = task?.title || '';
        $('#taskDescription').value = task?.description || '';
        $('#taskPlannerDate').value = task?.planner_date || state.selectedDate;
        $('#taskCategory').value = task?.category_id || state.categories[0]?.id || '';
        $('#taskPriority').value = task?.priority_id || priorityBySlug('medium')?.id || '';
        $('#taskDuration').value = task?.duration_minutes || 30;
        $('#taskDueTime').value = task?.due_time ? task.due_time.slice(0, 5) : '';
        $('#taskStatus').value = task?.status || 'pending';
        $('#taskLink').value = task?.link_url || '';
        $('#taskNotes').value = task?.notes || '';
        $('#taskPomodoro').checked = Number(task?.pomodoro_enabled || 0) === 1;
        $('#taskDialog').showModal();
    }

    function closeTaskDialog() {
        $('#taskDialog').close();
    }

    async function saveTaskFromForm(event) {
        event.preventDefault();
        const id = $('#taskId').value;
        const payload = {
            planner_date: $('#taskPlannerDate').value || state.selectedDate,
            title: $('#taskTitle').value,
            description: $('#taskDescription').value,
            category_id: Number($('#taskCategory').value),
            priority_id: Number($('#taskPriority').value),
            duration_minutes: Number($('#taskDuration').value),
            due_time: $('#taskDueTime').value || null,
            link_url: $('#taskLink').value || null,
            notes: $('#taskNotes').value,
            status: $('#taskStatus').value,
            pomodoro_enabled: $('#taskPomodoro').checked ? 1 : 0,
        };

        const existingTask = id ? state.tasks.find((task) => Number(task.id) === Number(id)) : null;
        if (isPastDate(payload.planner_date) && (!existingTask || existingTask.planner_date !== payload.planner_date)) {
            notifyPastCreateBlocked();
            return;
        }

        if (id) {
            await updateTask(id, payload);
            notify('Task updated.');
        } else {
            await createTask(payload);
        }
        closeTaskDialog();
    }

    async function uploadAttachment(id, file) {
        if (file.size > 5 * 1024 * 1024) {
            throw new Error('Image must be 5 MB or smaller.');
        }
        const form = new FormData();
        form.append('image', file);
        const response = await api(`/api/tasks/${id}/attachments`, {
            method: 'POST',
            body: form,
        });

        state.tasks = state.tasks.map((task) => {
            if (Number(task.id) !== Number(id)) {
                return task;
            }
            return { ...task, attachments: [response.attachment, ...(task.attachments || [])] };
        });
        render();
        notify('Image attached.');
    }

    async function addCategory() {
        const name = window.prompt('Category name');
        if (!name) {
            return;
        }
        const palette = ['#2563eb', '#10a37f', '#d97706', '#db2777', '#7c3aed', '#0891b2'];
        const color = palette[state.categories.length % palette.length];
        const response = await sendJson('/api/categories', 'POST', { name, color });
        state.categories.push(response.category);
        renderSelects();
        $('#taskCategory').value = response.category.id;
        notify('Category created.');
    }

    async function saveJournal(bodyOverride = null, shouldNotify = true) {
        const body = typeof bodyOverride === 'string' ? bodyOverride : $('#journalBody').value;
        const response = await sendJson('/api/journal', 'PUT', {
            date: state.selectedDate,
            body,
            voice_transcript: $('#voiceTranscript').textContent,
            mood: $('#journalMood').value,
        });
        state.journal = response.journal;
        $('#journalBody').value = state.journal?.body || body;
        if (shouldNotify) {
            notify('Journal saved.');
        }
    }

    async function clearJournalAfterTaskCreation() {
        $('#journalBody').value = '';
        $('#voiceTranscript').textContent = '';
        state.journal = { ...(state.journal || {}), body: '', voice_transcript: '', mood: $('#journalMood').value };
        await saveJournal('', false);
    }

    async function convertJournalToTasks() {
        const transcript = $('#journalBody').value.trim();
        if (!transcript) {
            notify('Write or record your plan first.');
            return;
        }

        if (!canCreateTasksForDate()) {
            notifyPastCreateBlocked();
            return;
        }

        state.journal = { ...(state.journal || {}), body: transcript, mood: $('#journalMood').value };
        showVoiceDock('Creating tasks with Gemini', transcript);
        $('#convertJournalButton').disabled = true;

        try {
            await saveJournal(transcript, false);
            await createTasksFromAi(transcript);
            await clearJournalAfterTaskCreation();
        } catch (error) {
            notify(`Gemini unavailable: ${error.message || 'request failed'}. No tasks were created.`);
        } finally {
            $('#convertJournalButton').disabled = !canCreateTasksForDate();
            showVoiceDock('Ready');
            hideVoiceDock();
        }
    }

    async function setTheme(themeId) {
        const response = await sendJson('/api/theme', 'POST', { theme_id: Number(themeId) });
        state.user.theme_id = response.theme.id;
        state.user.theme_slug = response.theme.slug;
        render();
        notify(`${response.theme.name} theme applied.`);
    }

    async function runSearch() {
        const params = new URLSearchParams();
        if ($('#searchQuery').value) params.set('q', $('#searchQuery').value);
        if ($('#searchCategory').value) params.set('category_id', $('#searchCategory').value);
        if ($('#searchPriority').value) params.set('priority_id', $('#searchPriority').value);
        if ($('#searchDate').value) params.set('date', $('#searchDate').value);
        const response = await api(`/api/search?${params.toString()}`);
        $('#searchResults').innerHTML = response.results.length
            ? response.results.map((task) => `
                <button class="search-result" type="button" data-history-date="${task.planner_date}">
                    <span>${escapeHtml(task.title)}</span>
                    <b>${escapeHtml(task.planner_date)}</b>
                </button>
            `).join('')
            : '<div class="empty-state">No matching tasks.</div>';
        refreshIcons();
    }

    function exportTasks(format) {
        window.location.href = `/export/tasks?format=${encodeURIComponent(format)}&date=${encodeURIComponent(state.selectedDate)}`;
    }

    function priorityBySlug(slug) {
        return state.priorities.find((priority) => priority.slug === slug);
    }

    function categoryByName(name) {
        return state.categories.find((category) => category.name.toLowerCase() === name.toLowerCase());
    }

    function setView(view) {
        state.activeView = view;
        $$('[data-view-panel]').forEach((panel) => panel.classList.toggle('active', panel.dataset.viewPanel === view));
        $$('.nav-item[data-view]').forEach((button) => button.classList.toggle('active', button.dataset.view === view));
        $('.sidebar').classList.remove('open');
        renderCalendar();
        refreshIcons();
    }

    function showVoiceDock(status = 'Ready', transcript = '') {
        const dock = $('#voiceDock');
        if (!dock) {
            return;
        }
        window.clearTimeout(state.voiceDockTimer);
        $('#voiceStatus').textContent = status;
        $('#voiceTranscript').textContent = transcript;
        dock.classList.add('active');
    }

    function hideVoiceDock(delay = 1600) {
        const dock = $('#voiceDock');
        if (!dock) {
            return;
        }
        window.clearTimeout(state.voiceDockTimer);
        state.voiceDockTimer = window.setTimeout(() => {
            dock.classList.remove('active');
        }, delay);
    }
    function notify(message, browser = false) {
        state.notifications.unshift(message);
        state.notifications = state.notifications.slice(0, 12);
        renderNotifications();

        if (browser && window.Notification?.permission === 'granted') {
            new Notification('SpeakPlan', { body: message });
        }
    }

    function requestNotifications() {
        if (!window.Notification) {
            notify('Browser notifications are unavailable.');
            return;
        }
        Notification.requestPermission().then((permission) => {
            notify(permission === 'granted' ? 'Notifications enabled.' : 'Notifications not enabled.');
        });
    }

    async function markMissedTasks() {
        if (state.selectedDate !== todayString()) {
            return;
        }

        const now = new Date();
        for (const task of state.tasks) {
            if (!task.due_time || task.status === 'done' || task.status === 'missed') {
                continue;
            }
            const due = new Date(`${state.selectedDate}T${task.due_time}`);
            if (due < now) {
                await updateTask(task.id, { status: 'missed' }, false);
                notify(`You missed ${task.title}.`, true);
            }
        }
        render();
    }

    function setupVoice() {
        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (!SpeechRecognition) {
            return;
        }

        state.recognition = new SpeechRecognition();
        state.recognition.lang = 'en-US';
        state.recognition.interimResults = false;
        state.recognition.continuous = false;

        state.recognition.onstart = () => {
            state.listening = true;
            $('#micButton').classList.add('listening');
            showVoiceDock('Listening', '');
        };

        state.recognition.onend = () => {
            state.listening = false;
            $('#micButton').classList.remove('listening');
            showVoiceDock('Ready');
            hideVoiceDock();
        };

        state.recognition.onresult = (event) => {
            const transcript = Array.from(event.results)
                .map((result) => result[0].transcript)
                .join(' ')
                .trim();
            showVoiceDock('Processing', transcript);
            handleVoiceCommand(transcript)
                .catch((error) => notify(error.message || 'Voice command failed.'))
                .finally(() => hideVoiceDock(1800));
        };
    }

    function toggleVoice() {
        if (!state.recognition) {
            notify('Speech recognition is unavailable in this browser.');
            showVoiceDock('Ready', 'Try Chrome or Edge for voice commands.');
            hideVoiceDock(2800);
            return;
        }

        if (state.listening) {
            state.recognition.stop();
        } else {
            state.recognition.start();
        }
    }

    function recordJournalVoice() {
        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (!SpeechRecognition) {
            notify('Voice journal is unavailable in this browser.');
            return;
        }

        if (state.journalRecording && state.journalRecorder) {
            state.journalRecording = false;
            state.journalRecorder.stop();
            return;
        }

        const recorder = new SpeechRecognition();
        state.journalRecorder = recorder;
        state.journalRecording = true;
        state.journalRecordingBase = $('#journalBody').value.trim();
        state.journalFinalTranscript = '';
        recorder.lang = 'en-US';
        recorder.interimResults = true;
        recorder.continuous = true;

        recorder.onstart = () => {
            $('#journalMicButton').classList.add('listening');
            showVoiceDock('Listening', '');
        };

        recorder.onresult = (event) => {
            const finalChunks = [];
            const interimChunks = [];
            for (let index = event.resultIndex; index < event.results.length; index += 1) {
                const part = event.results[index][0].transcript.trim();
                if (!part) {
                    continue;
                }
                if (event.results[index].isFinal) {
                    finalChunks.push(part);
                } else {
                    interimChunks.push(part);
                }
            }

            if (finalChunks.length) {
                state.journalFinalTranscript = [state.journalFinalTranscript, ...finalChunks]
                    .filter(Boolean)
                    .join(' ')
                    .replace(/\s{2,}/g, ' ')
                    .trim();
            }

            const interim = interimChunks.join(' ').trim();
            const body = [state.journalRecordingBase, state.journalFinalTranscript, interim]
                .filter(Boolean)
                .join(' ')
                .replace(/\s{2,}/g, ' ')
                .trim();

            if (!body) {
                return;
            }

            $('#journalBody').value = body;
            state.journal = { ...(state.journal || {}), body };
            showVoiceDock(finalChunks.length ? 'Captured' : 'Listening', [...finalChunks, interim].filter(Boolean).join(' '));
        };

        recorder.onerror = (event) => {
            notify(event.error ? `Voice error: ${event.error}` : 'Voice journal stopped.');
        };

        recorder.onend = () => {
            const body = $('#journalBody').value.trim();
            state.journalRecording = false;
            state.journalRecorder = null;
            state.journalRecordingBase = '';
            state.journalFinalTranscript = '';
            state.journal = { ...(state.journal || {}), body };
            $('#journalMicButton').classList.remove('listening');
            showVoiceDock(body ? 'Captured' : 'Ready', body);
            hideVoiceDock(body ? 1400 : 900);
            notify(body ? 'Journal voice updated.' : 'No speech captured.');
        };

        recorder.start();
    }
    async function handleVoiceCommand(transcript) {
        const text = transcript.toLowerCase();
        notify(`Voice: ${transcript}`);

        if (text.includes('dark mode')) {
            const theme = state.themes.find((item) => item.slug === 'dark');
            if (theme) await setTheme(theme.id);
            return;
        }

        for (const theme of state.themes) {
            if (text.includes(`${theme.slug} theme`) || text.includes(`${theme.name.toLowerCase()} mode`)) {
                await setTheme(theme.id);
                return;
            }
        }

        if (text.includes('export') && text.includes('task')) {
            exportTasks(text.includes('excel') ? 'xls' : 'csv');
            return;
        }

        const mark = text.match(/mark task (one|two|three|four|five|six|seven|eight|nine|ten|\d+) as (done|finished|complete)/);
        if (mark) {
            const index = wordToNumber(mark[1]) - 1;
            const task = state.tasks[index];
            if (task) {
                await updateTask(task.id, { status: 'done' });
                notify(`${task.title} marked done.`);
            }
            return;
        }

        if (!looksLikePlannerSpeech(transcript)) {
            notify('I heard you, but I could not detect planner tasks.');
            return;
        }

        if (!canCreateTasksForDate()) {
            notifyPastCreateBlocked();
            return;
        }

        try {
            await createTasksFromAi(transcript);
        } catch (error) {
            notify(`Gemini unavailable: ${error.message || 'request failed'}. No tasks were created.`);
        }
    }

    function looksLikePlannerSpeech(transcript) {
        const text = transcript.toLowerCase();
        return [
            'to do', 'todo', 'task', 'tasks', 'plan', 'schedule', 'i need', 'need to',
            'i have to', 'add', 'create', 'study', 'course', 'homework', 'assignment',
            'meeting', 'meet', 'family', 'workout', 'read', 'reading', 'pray', 'prayer',
        ].some((phrase) => text.includes(phrase)) || state.categories.some((category) => text.includes(category.name.toLowerCase()));
    }

    function parseSpokenTasks(transcript) {
        const parts = splitSpokenTasks(transcript);
        const source = parts.length ? parts : [transcript];
        return source.map((part) => parseSpokenTask(part)).filter((task) => task.title.trim() !== '');
    }

    function splitSpokenTasks(transcript) {
        return transcript
            .replace(/\b(first|second|third|fourth|fifth|1st|2nd|3rd|4th|5th)\b/ig, '. ')
            .split(/\s+(?:then|and then|after that|also|plus|next)\s+|[,;]+|\.\s+/i)
            .map((part) => part.trim())
            .filter((part) => part.length > 3)
            .flatMap((part) => part.split(/\s+and\s+(?=i\s+(?:need|will|have)|(?:study|read|meet|pray|workout|finish|watch|attend)\b)/i))
            .map((part) => part.trim())
            .filter((part) => part.length > 3);
    }


    function categoryForTranscript(lower) {
        const bySlug = (slug) => state.categories.find((item) => item.slug === slug);
        if (/\b(study|course|lecture|homework|assignment|algebra|edx|youtube|doctor|dr\.?|class)\b/i.test(lower)) {
            return bySlug('study') || bySlug('education') || bySlug('personal') || state.categories[0];
        }
        if (/\b(family|gathering|meet|meeting|friend|home)\b/i.test(lower)) {
            return bySlug('personal') || state.categories[0];
        }
        return null;
    }
    function parseSpokenTask(transcript) {
        let text = transcript.trim();
        const lower = text.toLowerCase();
        let priority = priorityBySlug('medium');
        for (const item of state.priorities) {
            if (lower.includes(`${item.slug} priority`) || lower.includes(item.name.toLowerCase())) {
                priority = item;
            }
        }

        let category = categoryForTranscript(lower) || state.categories.find((item) => item.slug === 'personal') || state.categories[0];
        for (const item of state.categories) {
            if (lower.includes(item.name.toLowerCase())) {
                category = item;
            }
        }

        let duration = 30;
        const durationMatch = lower.match(/(\d+(?:\.\d+)?)\s*(hour|hours|hr|hrs|minute|minutes|min|mins)/);
        if (durationMatch) {
            const number = Number(durationMatch[1]);
            duration = durationMatch[2].startsWith('hour') || durationMatch[2].startsWith('hr') ? Math.round(number * 60) : Math.round(number);
        }

        let dueTime = null;
        const timeMatch = lower.match(/\b(?:at|by)\s+(\d{1,2})(?::(\d{2}))?\s*(am|pm)?/);
        if (timeMatch) {
            let hour = Number(timeMatch[1]);
            const minute = Number(timeMatch[2] || 0);
            const meridian = timeMatch[3];
            if (meridian === 'pm' && hour < 12) hour += 12;
            if (meridian === 'am' && hour === 12) hour = 0;
            dueTime = `${String(hour).padStart(2, '0')}:${String(minute).padStart(2, '0')}`;
        }

        text = text
            .replace(/\b(\w+)\s+\1\b/ig, '$1')
            .replace(/\bare you always been\b/ig, '')
            .replace(/\bfrom my day\b/ig, '')
            .replace(/create a new task/ig, '')
            .replace(/create task/ig, '')
            .replace(/add task/ig, '')
            .replace(/new task/ig, '')
            .replace(/\badd\s+(?:my\s+)?(?:course|class)\s+/ig, '')
            .replace(/\b(i need to|i need|need to|i have to|i will|i want to|today|my to do list|my todo list|to do list|todo list)\b/ig, '')
            .replace(/\b(high|medium|low) priority\b/ig, '')
            .replace(/(\d+(?:\.\d+)?)\s*(hour|hours|hr|hrs|minute|minutes|min|mins)/ig, '')
            .replace(/\b(?:at|by)\s+\d{1,2}(?::\d{2})?\s*(am|pm)?/ig, '')
            .replace(/\bspend\s+(?:in|on)\s+(?:this\s+)?(?:course|class|task)\b/ig, '')
            .replace(/\bspend\b/ig, '')
            .replace(/^\s*(and|then|also|plus)\s+/ig, '')
            .replace(/\s{2,}/g, ' ')
            .trim();

        for (const item of state.categories) {
            text = text.replace(new RegExp(`\\b${escapeRegex(item.name)}\\b`, 'ig'), '').trim();
        }

        return {
            planner_date: state.selectedDate,
            title: text || transcript,
            category_id: Number(category?.id),
            priority_id: Number(priority?.id),
            duration_minutes: duration,
            due_time: dueTime,
            description: '',
            notes: `Created by voice: "${transcript}"`,
            pomodoro_enabled: duration >= 25 ? 1 : 0,
        };
    }

    function wordToNumber(value) {
        const words = {
            one: 1,
            two: 2,
            three: 3,
            four: 4,
            five: 5,
            six: 6,
            seven: 7,
            eight: 8,
            nine: 9,
            ten: 10,
        };
        return words[value] || Number(value);
    }

    function escapeRegex(value) {
        return String(value).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }

    function rememberHistory(date) {
        const dates = getHistoryDates().filter((item) => item !== date);
        dates.unshift(date);
        localStorage.setItem('speakplan.history', JSON.stringify(dates.slice(0, 20)));
    }

    function getHistoryDates() {
        try {
            return JSON.parse(localStorage.getItem('speakplan.history') || '[]');
        } catch {
            return [];
        }
    }

    function refreshIcons() {
        window.lucide?.createIcons();
    }

    function bindEvents() {
        $('#datePicker').value = state.selectedDate;
        $('#datePicker').addEventListener('change', (event) => loadDate(event.target.value));
        $('#addTaskButton').addEventListener('click', () => openTaskDialog());
        $('#micButton').addEventListener('click', toggleVoice);
        $('#journalMicButton').addEventListener('click', recordJournalVoice);
        $('#journalBody').addEventListener('input', () => {
            state.journal = { ...(state.journal || {}), body: $('#journalBody').value, mood: $('#journalMood').value };
        });
        $('#saveJournalButton').addEventListener('click', saveJournal);
        $('#convertJournalButton').addEventListener('click', convertJournalToTasks);
        $('#notificationButton').addEventListener('click', requestNotifications);
        $('#mobileMenuButton').addEventListener('click', () => $('.sidebar').classList.toggle('open'));
        $('#taskForm').addEventListener('submit', saveTaskFromForm);
        $('#closeTaskDialog').addEventListener('click', closeTaskDialog);
        $('#addCategoryButton').addEventListener('click', addCategory);
        $('#runSearchButton').addEventListener('click', runSearch);

        $$('.nav-item[data-view]').forEach((button) => {
            button.addEventListener('click', () => setView(button.dataset.view));
        });

        $$('[data-export]').forEach((button) => {
            button.addEventListener('click', () => exportTasks(button.dataset.export));
        });

        $('#taskList').addEventListener('click', async (event) => {
            const button = event.target.closest('[data-action]');
            if (!button) {
                return;
            }
            const { action, id } = button.dataset;
            const task = state.tasks.find((item) => Number(item.id) === Number(id));
            if (action === 'edit') openTaskDialog(task);
            if (action === 'delete') await deleteTask(id);
            if (action === 'tomorrow') await moveTomorrow(id);
            if (action === 'start') await startTimer(id);
            if (action === 'pause') pauseTimer(id);
            if (action === 'resume') resumeTimer(id);
            if (action === 'reset') resetTimer(id);
        });

        $('#taskList').addEventListener('change', async (event) => {
            if (event.target.matches('[data-action="toggle"]')) {
                await updateTask(event.target.dataset.id, { status: event.target.checked ? 'done' : 'pending' });
            }
            if (event.target.matches('.attachment-input') && event.target.files[0]) {
                const input = event.target;
                try {
                    await uploadAttachment(input.dataset.id, input.files[0]);
                } catch (error) {
                    notify(error.message || 'Image upload failed.');
                } finally {
                    input.value = '';
                }
            }
        });

        document.addEventListener('click', (event) => {
            const historyButton = event.target.closest('[data-history-date]');
            if (historyButton) {
                setView('planner');
                loadDate(historyButton.dataset.historyDate);
            }

            const calendarButton = event.target.closest('[data-calendar-date]');
            if (calendarButton) {
                setView('planner');
                loadDate(calendarButton.dataset.calendarDate);
            }

            const swatch = event.target.closest('[data-theme-id]');
            if (swatch) {
                setTheme(swatch.dataset.themeId);
            }
        });
    }

    bindEvents();
    setupVoice();
    loadDate().catch((error) => {
        notify(error.message || 'Could not load planner.');
    });
    window.setInterval(markMissedTasks, 60000);
})();
