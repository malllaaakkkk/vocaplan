<div id="appRoot" class="app-shell" data-csrf="<?= e($csrf) ?>" data-user-name="<?= e($user['name'] ?? 'Planner') ?>">
    <aside class="sidebar">
        <a class="brand-mark app-brand" href="/">
            <span class="brand-symbol">S</span>
            <span>SpeakPlan</span>
        </a>
        <nav class="side-nav" aria-label="Primary">
            <button class="nav-item active" type="button" data-view="planner"><i data-lucide="layout-dashboard"></i><span>Planner</span></button>
            <button class="nav-item" type="button" data-view="calendar"><i data-lucide="calendar-days"></i><span>Calendar</span></button>
            <button class="nav-item" type="button" data-view="history"><i data-lucide="history"></i><span>History</span></button>
            <button class="nav-item" type="button" data-view="search"><i data-lucide="search"></i><span>Search</span></button>
            <button class="nav-item" type="button" data-view="profile"><i data-lucide="user-round"></i><span>Profile</span></button>
        </nav>
        <form class="logout-form" method="post" action="/logout">
            <?= \App\Core\Csrf::field() ?>
            <button class="nav-item" type="submit"><i data-lucide="log-out"></i><span>Logout</span></button>
        </form>
    </aside>

    <main class="main-surface">
        <header class="topbar">
            <div>
                <p class="eyebrow" id="todayLabel"></p>
                <h1 id="welcomeTitle">Welcome</h1>
            </div>
            <div class="topbar-actions">
                <input id="datePicker" class="date-input" type="date">
                <button class="ghost-button topbar-today" id="todayButton" type="button"><i data-lucide="calendar-clock"></i><span>Today</span></button>
                <button class="icon-button" id="notificationButton" type="button" title="Notifications"><i data-lucide="bell"></i></button>
                <button class="icon-button mobile-menu-button" id="mobileMenuButton" type="button" title="Menu"><i data-lucide="menu"></i></button>
            </div>
        </header>

        <section class="view active" data-view-panel="planner">
            <div class="dashboard-grid">
                <section class="metric-panel progress-panel">
                    <div class="panel-heading">
                        <span>Daily Progress</span>
                        <strong id="completionPercent">0%</strong>
                    </div>
                    <div class="progress-track"><span id="progressFill"></span></div>
                    <div class="metric-row">
                        <span><b id="doneCount">0</b> finished</span>
                        <span><b id="remainingCount">0</b> remaining</span>
                    </div>
                </section>
                <section class="metric-panel">
                    <div class="panel-heading">
                        <span>Today's Statistics</span>
                        <i data-lucide="bar-chart-3"></i>
                    </div>
                    <div class="stat-list">
                        <span><b id="studyHours">0h</b> study</span>
                        <span><b id="activeCategory">-</b> category</span>
                        <span><b id="completionRate">0%</b> completion</span>
                    </div>
                </section>
                <section class="metric-panel">
                    <div class="panel-heading">
                        <span id="timedTasksTitle">Upcoming Tasks</span>
                        <i data-lucide="clock-3"></i>
                    </div>
                    <div id="upcomingList" class="mini-list"></div>
                </section>
                <section class="metric-panel">
                    <div class="panel-heading">
                        <span>Notifications</span>
                        <i data-lucide="radio"></i>
                    </div>
                    <div id="notificationList" class="mini-list"></div>
                </section>
            </div>

            <section class="workspace-row">
                <div class="planner-surface">
                    <div class="surface-heading">
                        <div>
                            <p class="eyebrow">Daily Planner</p>
                            <div class="heading-line"><h2 id="plannerDateTitle"></h2><span class="date-state-badge today" id="dateContextBadge">Today</span></div>
                        </div>
                        <div class="button-cluster">
                            <button class="ghost-button" type="button" data-export="csv"><i data-lucide="file-spreadsheet"></i><span>CSV</span></button>
                            <button class="ghost-button" type="button" data-export="xls"><i data-lucide="sheet"></i><span>Excel</span></button>
                        </div>
                    </div>
                    <div id="taskList" class="task-list"></div>
                </div>

                <aside class="insight-column">
                    <section class="utility-panel">
                        <div class="surface-heading compact">
                            <h2>Weekly Summary</h2>
                        </div>
                        <canvas id="weeklyChart" height="220"></canvas>
                    </section>
                    <section class="utility-panel">
                        <div class="surface-heading compact">
                            <h2>Voice Journal</h2>
                            <button class="icon-button" id="journalMicButton" type="button" title="Voice journal"><i data-lucide="mic-2"></i></button>
                        </div>
                        <textarea id="journalBody" rows="5" placeholder="How was your day?"></textarea>
                        <div class="button-cluster end">
                            <select id="journalMood">
                                <option value="steady">Steady</option>
                                <option value="focused">Focused</option>
                                <option value="tired">Tired</option>
                                <option value="proud">Proud</option>
                            </select>
                            <button class="secondary-action compact-action" id="convertJournalButton" type="button"><i data-lucide="list-plus"></i><span>Make Tasks</span></button>
                            <button class="primary-small" id="saveJournalButton" type="button">Save</button>
                        </div>
                    </section>
                </aside>
            </section>
        </section>

        <section class="view" data-view-panel="calendar">
            <div class="planner-surface">
                <div class="surface-heading">
                    <div>
                        <p class="eyebrow">Calendar</p>
                        <h2>Planner History</h2>
                    </div>
                </div>
                <div id="calendarMount" class="calendar-mount"></div>
            </div>
        </section>

        <section class="view" data-view-panel="history">
            <div class="planner-surface">
                <div class="surface-heading">
                    <div>
                        <p class="eyebrow">History</p>
                        <h2>Saved Days</h2>
                    </div>
                </div>
                <div id="historyList" class="history-list"></div>
            </div>
        </section>

        <section class="view" data-view-panel="search">
            <div class="planner-surface">
                <div class="surface-heading">
                    <div>
                        <p class="eyebrow">Search</p>
                        <h2>Find Tasks</h2>
                    </div>
                </div>
                <div class="search-bar">
                    <input id="searchQuery" type="search" placeholder="Task, note, or description">
                    <select id="searchCategory"></select>
                    <select id="searchPriority"></select>
                    <input id="searchDate" type="date">
                    <button class="primary-small" id="runSearchButton" type="button"><i data-lucide="search"></i><span>Search</span></button>
                </div>
                <div id="searchResults" class="search-results"></div>
            </div>
        </section>

        <section class="view" data-view-panel="profile">
            <div class="planner-surface">
                <div class="surface-heading">
                    <div>
                        <p class="eyebrow">Profile</p>
                        <h2 id="profileName"></h2>
                    </div>
                </div>
                <div class="profile-grid">
                    <div class="profile-photo" id="profileInitial"></div>
                    <div class="profile-details">
                        <p id="profileEmail"></p>
                        <div class="theme-grid" id="themeGrid"></div>
                    </div>
                    <div class="profile-stats">
                        <span><b id="profileTotalTasks">0</b> total tasks</span>
                        <span><b id="profileDoneTasks">0</b> completed</span>
                        <span><b id="profileStudyHours">0h</b> study time</span>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <button class="floating-button mic-button" id="micButton" type="button" title="Voice commands"><i data-lucide="mic"></i></button>
    <button class="floating-button add-button" id="addTaskButton" type="button" title="Add task"><i data-lucide="plus"></i></button>

    <div class="voice-dock" id="voiceDock" aria-live="polite">
        <span id="voiceStatus">Ready</span>
        <p id="voiceTranscript"></p>
    </div>

    <dialog id="taskDialog" class="modal">
        <form id="taskForm" method="dialog">
            <div class="surface-heading compact">
                <h2 id="taskDialogTitle">Task</h2>
                <button class="icon-button" value="cancel" type="button" id="closeTaskDialog" title="Close"><i data-lucide="x"></i></button>
            </div>
            <input type="hidden" id="taskId">
            <label>
                <span>Title</span>
                <input id="taskTitle" type="text" maxlength="160" required>
            </label>
            <label>
                <span>Description</span>
                <textarea id="taskDescription" rows="3"></textarea>
            </label>
            <div class="form-grid">
                <label>
                    <span>Date</span>
                    <input id="taskPlannerDate" type="date">
                </label>
                <label>
                    <span>Category</span>
                    <select id="taskCategory"></select>
                </label>
                <label>
                    <span>Priority</span>
                    <select id="taskPriority"></select>
                </label>
                <label>
                    <span>Duration</span>
                    <input id="taskDuration" type="number" min="5" step="5" value="30">
                </label>
                <label>
                    <span>Due Time</span>
                    <input id="taskDueTime" type="time">
                </label>
                <label>
                    <span>Status</span>
                    <select id="taskStatus">
                        <option value="pending">Pending</option>
                        <option value="in_progress">In progress</option>
                        <option value="done">Done</option>
                        <option value="missed">Missed</option>
                    </select>
                </label>
            </div>
            <label>
                <span>Link</span>
                <input id="taskLink" type="url" placeholder="https://example.com">
            </label>
            <label>
                <span>Notes</span>
                <textarea id="taskNotes" rows="3"></textarea>
            </label>
            <label class="check-row">
                <input id="taskPomodoro" type="checkbox">
                <span>Pomodoro mode</span>
            </label>
            <div class="button-cluster end">
                <button class="secondary-action" type="button" id="addCategoryButton">New category</button>
                <button class="primary-action compact-action" type="submit">Save task</button>
            </div>
        </form>
    </dialog>
</div>
