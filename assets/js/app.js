(function () {
  'use strict';

  var bootstrapEl = document.getElementById('app-bootstrap');
  if (!bootstrapEl) return;
  var BOOTSTRAP = JSON.parse(bootstrapEl.textContent || '{}');

  var curriculum = BOOTSTRAP.curriculum || { parts: [] };
  var activeTrackId = BOOTSTRAP.activeTrackId || 'python';
  var csrfToken = BOOTSTRAP.csrfToken || '';

  // Flatten lessons for sequential Prev / Next navigation
  var flatLessons = [];
  (curriculum.parts || []).forEach(function (part) {
    (part.lessons || []).forEach(function (lesson) {
      flatLessons.push({
        partId: part.id,
        partNumber: part.number,
        partTitle: part.title,
        lesson: lesson
      });
    });
  });

  var STORAGE_PREFIX = 'koderasa_v1_' + activeTrackId + '_';
  var state = {
    currentIndex: 0,
    completedIds: loadJson(STORAGE_PREFIX + 'completed', {}),
    savedCode: loadJson(STORAGE_PREFIX + 'code', {}),
    localHintStep: 0,
    aiHintLevel: 0,
    lastErrorText: '',
    errorLine: null,
    isRunning: false
  };

  // DOM References
  var els = {
    syllabusToggle: document.getElementById('btn-syllabus-toggle'),
    syllabusClose: document.getElementById('btn-syllabus-close'),
    syllabusDrawer: document.getElementById('syllabus-drawer'),
    drawerBackdrop: document.getElementById('drawer-backdrop'),
    syllabusList: document.getElementById('syllabus-list'),
    trackSelect: document.getElementById('track-select'),
    themeToggle: document.getElementById('btn-theme-toggle'),
    themeToggleText: document.getElementById('theme-toggle-text'),
    progressLabel: document.getElementById('progress-label'),
    progressFill: document.getElementById('progress-fill'),
    progressBarWrap: document.getElementById('progress-bar-wrap'),
    pyodideStatus: document.getElementById('pyodide-status'),
    pyodideStatusText: document.getElementById('pyodide-status-text'),

    partBadge: document.getElementById('part-badge'),
    lessonDuration: document.getElementById('lesson-duration'),
    lessonPassBadge: document.getElementById('lesson-pass-badge'),
    lessonArticle: document.getElementById('lesson-article'),
    lessonScroll: document.getElementById('lesson-scroll'),
    lessonTitle: document.getElementById('lesson-title'),
    lessonSummary: document.getElementById('lesson-summary'),
    lessonBody: document.getElementById('lesson-body'),
    lessonCodeExample: document.getElementById('lesson-code-example'),
    btnLoadExample: document.getElementById('btn-load-example'),
    gotchaTitle: document.getElementById('gotcha-title'),
    gotchaBody: document.getElementById('gotcha-body'),
    quizQuestion: document.getElementById('quiz-question'),
    quizOptions: document.getElementById('quiz-options'),
    quizFeedback: document.getElementById('quiz-feedback'),
    exercisePrompt: document.getElementById('exercise-prompt'),

    btnLocalHint: document.getElementById('btn-local-hint'),
    localHintStep: document.getElementById('local-hint-step'),
    btnAiHint: document.getElementById('btn-ai-hint'),
    hintPanel: document.getElementById('hint-panel'),
    hintSourceLabel: document.getElementById('hint-source-label'),
    hintText: document.getElementById('hint-text'),
    btnHintClose: document.getElementById('btn-hint-close'),

    btnPrev: document.getElementById('btn-prev-lesson'),
    btnNext: document.getElementById('btn-next-lesson'),
    lessonCounter: document.getElementById('lesson-counter'),

    codeEditor: document.getElementById('code-editor'),
    lineGutter: document.getElementById('line-gutter'),
    lineHighlightLayer: document.getElementById('line-highlight-layer'),
    errorLinePill: document.getElementById('error-line-pill'),
    btnResetCode: document.getElementById('btn-reset-code'),
    btnRunCode: document.getElementById('btn-run-code'),
    btnTestCode: document.getElementById('btn-test-code'),

    consoleOutput: document.getElementById('console-output'),
    btnClearOutput: document.getElementById('btn-clear-output'),
    testSummaryChip: document.getElementById('test-summary-chip'),
    errorCard: document.getElementById('error-explainer-card'),
    errorTypeBadge: document.getElementById('error-type-badge'),
    errorLineRef: document.getElementById('error-line-ref'),
    errorIndoSummary: document.getElementById('error-indo-summary'),
    errorIndoFix: document.getElementById('error-indo-fix'),
    errorRawTrace: document.getElementById('error-raw-trace'),
    testResultsList: document.getElementById('test-results-list')
  };

  function loadJson(key, fallback) {
    try {
      var raw = localStorage.getItem(key);
      return raw ? JSON.parse(raw) : fallback;
    } catch (e) {
      return fallback;
    }
  }

  function saveJson(key, val) {
    try {
      localStorage.setItem(key, JSON.stringify(val));
    } catch (e) {}
  }

  function currentEntry() {
    return flatLessons[state.currentIndex] || null;
  }

  function formatInlineCode(text) {
    var escaped = String(text || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;');
    return escaped.replace(/`([^`]+)`/g, '<code>$1</code>');
  }

  // Theme handling
  function syncThemeLabel() {
    var current = document.documentElement.getAttribute('data-theme') || 'dark';
    els.themeToggleText.textContent = current === 'dark' ? 'Mode Terang' : 'Mode Gelap';
  }

  els.themeToggle.addEventListener('click', function () {
    var current = document.documentElement.getAttribute('data-theme') || 'dark';
    var next = current === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', next);
    try {
      localStorage.setItem('koderasa_theme', next);
    } catch (e) {}
    syncThemeLabel();
  });

  // Track selector
  els.trackSelect.addEventListener('change', function () {
    var chosen = els.trackSelect.value;
    if (chosen && chosen !== activeTrackId) {
      window.location.search = '?track=' + encodeURIComponent(chosen);
    }
  });

  // Syllabus drawer
  function openDrawer() {
    els.drawerBackdrop.hidden = false;
    els.syllabusDrawer.setAttribute('aria-hidden', 'false');
    els.syllabusToggle.setAttribute('aria-expanded', 'true');
    requestAnimationFrame(function () {
      els.drawerBackdrop.classList.add('is-open');
      els.syllabusDrawer.classList.add('is-open');
    });
    els.syllabusClose.focus();
  }

  function closeDrawer() {
    els.drawerBackdrop.classList.remove('is-open');
    els.syllabusDrawer.classList.remove('is-open');
    els.syllabusDrawer.setAttribute('aria-hidden', 'true');
    els.syllabusToggle.setAttribute('aria-expanded', 'false');
    setTimeout(function () {
      els.drawerBackdrop.hidden = true;
    }, 260);
    els.syllabusToggle.focus();
  }

  els.syllabusToggle.addEventListener('click', openDrawer);
  els.syllabusClose.addEventListener('click', closeDrawer);
  els.drawerBackdrop.addEventListener('click', closeDrawer);
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && els.syllabusDrawer.classList.contains('is-open')) {
      closeDrawer();
    }
  });

  function renderSyllabus() {
    els.syllabusList.innerHTML = '';
    var flatIdx = 0;

    (curriculum.parts || []).forEach(function (part) {
      var section = document.createElement('div');
      section.className = 'syllabus-part';

      var heading = document.createElement('h3');
      heading.className = 'syllabus-part-title';
      heading.textContent = part.number + ': ' + part.title;
      section.appendChild(heading);

      (part.lessons || []).forEach(function (lesson) {
        var idx = flatIdx++;
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'syllabus-lesson-btn';
        btn.dataset.active = idx === state.currentIndex ? 'true' : 'false';

        var titleSpan = document.createElement('span');
        titleSpan.textContent = lesson.title;

        var statusSpan = document.createElement('span');
        statusSpan.className = 'syllabus-status';
        var done = Boolean(state.completedIds[lesson.id]);
        statusSpan.dataset.done = done ? 'true' : 'false';
        statusSpan.textContent = done ? 'Lulus' : 'Belum';

        btn.appendChild(titleSpan);
        btn.appendChild(statusSpan);
        btn.addEventListener('click', function () {
          selectLesson(idx);
          closeDrawer();
        });

        section.appendChild(btn);
      });

      els.syllabusList.appendChild(section);
    });
  }

  function updateProgressBar() {
    var total = flatLessons.length;
    var doneCount = flatLessons.filter(function (entry) {
      return Boolean(state.completedIds[entry.lesson.id]);
    }).length;
    var pct = total > 0 ? Math.round((doneCount / total) * 100) : 0;

    els.progressLabel.textContent = doneCount + ' / ' + total + ' materi selesai';
    els.progressFill.style.width = pct + '%';
    els.progressBarWrap.setAttribute('aria-valuenow', String(pct));
  }

  // Code Editor Gutter & Error Line Highlighter
  function updateGutterAndHighlight() {
    var text = els.codeEditor.value || '';
    var lineCount = Math.max(1, text.split('\n').length);

    var gutterHtml = '';
    for (var i = 1; i <= lineCount; i++) {
      var cls = state.errorLine === i ? 'gutter-num is-error-line' : 'gutter-num';
      gutterHtml += '<div class="' + cls + '">' + i + '</div>';
    }
    els.lineGutter.innerHTML = gutterHtml;

    if (state.errorLine && state.errorLine >= 1 && state.errorLine <= lineCount) {
      var topPx = 14 + (state.errorLine - 1) * 22 - els.codeEditor.scrollTop;
      els.lineHighlightLayer.innerHTML = '<div class="error-line-band" style="top:' + topPx + 'px;"></div>';
      els.errorLinePill.textContent = 'Baris bermasalah: ' + state.errorLine;
      els.errorLinePill.hidden = false;
    } else {
      els.lineHighlightLayer.innerHTML = '';
      els.errorLinePill.hidden = true;
    }
  }

  function clearErrorHighlight() {
    state.errorLine = null;
    state.lastErrorText = '';
    els.errorCard.hidden = true;
    updateGutterAndHighlight();
  }

  els.codeEditor.addEventListener('input', function () {
    var entry = currentEntry();
    if (entry) {
      state.savedCode[entry.lesson.id] = els.codeEditor.value;
      saveJson(STORAGE_PREFIX + 'code', state.savedCode);
    }
    if (state.errorLine !== null) {
      state.errorLine = null;
    }
    updateGutterAndHighlight();
  });

  els.codeEditor.addEventListener('scroll', function () {
    els.lineGutter.scrollTop = els.codeEditor.scrollTop;
    updateGutterAndHighlight();
  });

  // Tab indentation (4 spaces) + Ctrl+Enter to run
  els.codeEditor.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
      e.preventDefault();
      executeLessonCode(false);
      return;
    }
    if (e.key === 'Tab') {
      e.preventDefault();
      var start = els.codeEditor.selectionStart;
      var end = els.codeEditor.selectionEnd;
      var val = els.codeEditor.value;
      els.codeEditor.value = val.slice(0, start) + '    ' + val.slice(end);
      els.codeEditor.selectionStart = els.codeEditor.selectionEnd = start + 4;
      els.codeEditor.dispatchEvent(new Event('input'));
    }
  });

  function renderLessonContent() {
    var entry = currentEntry();
    if (!entry) return;
    var lesson = entry.lesson;

    els.partBadge.textContent = entry.partNumber;
    els.lessonDuration.textContent = lesson.duration || '10 menit';
    var passed = Boolean(state.completedIds[lesson.id]);
    els.lessonPassBadge.dataset.passed = passed ? 'true' : 'false';
    els.lessonPassBadge.textContent = passed ? 'Lulus' : 'Belum Lulus';

    els.lessonTitle.textContent = lesson.title;
    els.lessonSummary.innerHTML = formatInlineCode(lesson.concept_summary || '');

    els.lessonBody.innerHTML = '';
    (lesson.explanation || []).forEach(function (para) {
      var p = document.createElement('p');
      p.innerHTML = formatInlineCode(para);
      els.lessonBody.appendChild(p);
    });

    els.lessonCodeExample.textContent = lesson.code_example || '';

    var gotcha = lesson.gotcha || {};
    els.gotchaTitle.textContent = gotcha.title || 'Catatan Praktis';
    els.gotchaBody.innerHTML = formatInlineCode(gotcha.body || '');

    // Quiz
    var quiz = lesson.quiz || {};
    els.quizQuestion.innerHTML = formatInlineCode(quiz.question || '');
    els.quizOptions.innerHTML = '';
    els.quizFeedback.hidden = true;
    els.quizFeedback.textContent = '';

    (quiz.options || []).forEach(function (optText, idx) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'quiz-option-btn';
      btn.setAttribute('role', 'radio');
      btn.setAttribute('aria-checked', 'false');
      btn.innerHTML = '<strong>' + String.fromCharCode(65 + idx) + '.</strong> <span>' + formatInlineCode(optText) + '</span>';

      btn.addEventListener('click', function () {
        var allBtns = els.quizOptions.querySelectorAll('.quiz-option-btn');
        allBtns.forEach(function (b) {
          b.dataset.state = '';
          b.setAttribute('aria-checked', 'false');
        });
        btn.setAttribute('aria-checked', 'true');
        var isRight = idx === quiz.correct_index;
        btn.dataset.state = isRight ? 'correct' : 'wrong';
        els.quizFeedback.hidden = false;
        els.quizFeedback.textContent = (isRight ? 'Tepat! ' : 'Belum tepat. ') + (quiz.explanation || '');
      });
      els.quizOptions.appendChild(btn);
    });

    // Exercise & hints
    var exercise = lesson.exercise || {};
    els.exercisePrompt.innerHTML = formatInlineCode(exercise.prompt || '');
    state.localHintStep = 0;
    state.aiHintLevel = 0;
    els.localHintStep.textContent = '0/' + ((exercise.hints || []).length || 3);
    els.hintPanel.hidden = true;

    // Code editor value
    var initialCode = Object.prototype.hasOwnProperty.call(state.savedCode, lesson.id)
      ? state.savedCode[lesson.id]
      : (exercise.starter_code || '');
    els.codeEditor.value = initialCode;

    // Reset console & feedback states
    clearErrorHighlight();
    els.consoleOutput.dataset.state = 'empty';
    els.consoleOutput.textContent = 'Tekan "Jalankan" atau Ctrl+Enter untuk mengeksekusi kode di browser via Pyodide.';
    els.testSummaryChip.dataset.state = 'idle';
    els.testSummaryChip.textContent = 'Siap diuji';
    els.testResultsList.innerHTML = '<li class="test-item-empty">Belum ada pengujian dijalankan pada materi ini.</li>';

    // Footer nav
    els.lessonCounter.textContent = (state.currentIndex + 1) + ' / ' + flatLessons.length;
    els.btnPrev.disabled = state.currentIndex === 0;
    els.btnNext.disabled = state.currentIndex >= flatLessons.length - 1;

    updateGutterAndHighlight();
    renderSyllabus();
    updateProgressBar();
  }

  function selectLesson(newIndex) {
    if (newIndex < 0 || newIndex >= flatLessons.length) return;
    state.currentIndex = newIndex;
    saveJson(STORAGE_PREFIX + 'last_index', newIndex);

    els.lessonArticle.classList.add('is-switching');
    setTimeout(function () {
      renderLessonContent();
      els.lessonScroll.scrollTop = 0;
      els.lessonArticle.classList.remove('is-switching');
    }, 110);
  }

  els.btnPrev.addEventListener('click', function () {
    selectLesson(state.currentIndex - 1);
  });

  els.btnNext.addEventListener('click', function () {
    selectLesson(state.currentIndex + 1);
  });

  els.btnLoadExample.addEventListener('click', function () {
    var entry = currentEntry();
    if (!entry) return;
    els.codeEditor.value = entry.lesson.code_example || '';
    els.codeEditor.dispatchEvent(new Event('input'));
    els.codeEditor.focus();
  });

  els.btnResetCode.addEventListener('click', function () {
    var entry = currentEntry();
    if (!entry) return;
    delete state.savedCode[entry.lesson.id];
    saveJson(STORAGE_PREFIX + 'code', state.savedCode);
    els.codeEditor.value = entry.lesson.exercise.starter_code || '';
    clearErrorHighlight();
    updateGutterAndHighlight();
  });

  els.btnClearOutput.addEventListener('click', function () {
    els.consoleOutput.dataset.state = 'empty';
    els.consoleOutput.textContent = 'Output dibersihkan.';
  });

  // Tiered local hints
  els.btnLocalHint.addEventListener('click', function () {
    var entry = currentEntry();
    if (!entry) return;
    var hints = (entry.lesson.exercise && entry.lesson.exercise.hints) || [];
    if (hints.length === 0) return;

    state.localHintStep = state.localHintStep >= hints.length ? 1 : state.localHintStep + 1;
    els.localHintStep.textContent = state.localHintStep + '/' + hints.length;
    els.hintSourceLabel.textContent = 'Petunjuk Bertahap (' + state.localHintStep + ' dari ' + hints.length + ')';
    els.hintText.textContent = hints[state.localHintStep - 1];
    els.hintPanel.hidden = false;
  });

  els.btnHintClose.addEventListener('click', function () {
    els.hintPanel.hidden = true;
  });

  // On-demand AI Hint via secure PHP endpoint -> gemini-3.5-flash-lite
  els.btnAiHint.addEventListener('click', async function () {
    var entry = currentEntry();
    if (!entry) return;

    state.aiHintLevel = Math.min(3, state.aiHintLevel + 1);
    els.btnAiHint.disabled = true;
    els.btnAiHint.textContent = 'Meminta Petunjuk AI...';
    els.hintSourceLabel.textContent = 'Tutor AI (' + (BOOTSTRAP.aiModel || 'gemini-3.5-flash-lite') + ')';
    els.hintText.textContent = 'Sedang menganalisis kode Anda tanpa membocorkan jawaban final...';
    els.hintPanel.hidden = false;

    try {
      var res = await fetch('api/hint.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': csrfToken
        },
        body: JSON.stringify({
          csrf_token: csrfToken,
          track_id: activeTrackId,
          lesson_id: entry.lesson.id,
          code: els.codeEditor.value,
          error: state.lastErrorText,
          level: state.aiHintLevel
        })
      });

      var data = await res.json();
      if (!res.ok || !data.ok) {
        els.hintText.textContent = (data && data.error) || 'Gagal meminta petunjuk AI.';
      } else {
        els.hintSourceLabel.textContent = 'Tutor AI Level ' + data.level + ' (Sisa kuota sesi: ' + data.remaining_quota + ')';
        els.hintText.textContent = data.hint;
      }
    } catch (err) {
      els.hintText.textContent = 'Gagal terhubung ke server PHP. Pastikan koneksi lokal aktif.';
    } finally {
      els.btnAiHint.disabled = false;
      els.btnAiHint.textContent = 'Minta Petunjuk AI';
    }
  });

  function setPyodideUi(status, text) {
    els.pyodideStatus.dataset.state = status;
    els.pyodideStatusText.textContent = text;
  }

  async function executeLessonCode(withTests) {
    if (state.isRunning) return;
    var entry = currentEntry();
    if (!entry) return;

    state.isRunning = true;
    els.btnRunCode.disabled = true;
    els.btnTestCode.disabled = true;
    clearErrorHighlight();

    els.consoleOutput.dataset.state = 'running';
    els.consoleOutput.textContent = 'Menjalankan kode Python di browser...';

    try {
      var tests = withTests ? ((entry.lesson.exercise && entry.lesson.exercise.tests) || []) : [];
      var result = await window.PyodideRunner.runCode(els.codeEditor.value, tests, setPyodideUi);

      var stdout = result.stdout || '';
      if (result.ok) {
        els.consoleOutput.dataset.state = stdout ? 'ok' : 'empty';
        els.consoleOutput.textContent = stdout || '(Program selesai dijalankan tanpa output ke layar)';
      } else {
        els.consoleOutput.dataset.state = 'error';
        els.consoleOutput.textContent = (stdout ? stdout + '\n' : '') + 'Eksekusi berhenti karena error. Lihat diagnosis di panel kanan.';
        state.lastErrorText = result.error || '';

        var explained = window.ErrorExplainer.explainPythonError(result.error);
        state.errorLine = explained.line;
        updateGutterAndHighlight();

        els.errorTypeBadge.textContent = explained.errorType;
        els.errorLineRef.textContent = explained.line ? 'Baris ' + explained.line : 'Lokasi baris tidak terdeteksi';
        els.errorIndoSummary.textContent = explained.summary;
        els.errorIndoFix.textContent = 'Saran perbaikan: ' + explained.fix;
        els.errorRawTrace.textContent = explained.raw;
        els.errorCard.hidden = false;
      }

      if (withTests) {
        renderTestResults(result, entry.lesson);
      }
    } catch (err) {
      els.consoleOutput.dataset.state = 'error';
      els.consoleOutput.textContent = err && err.message ? err.message : 'Gagal menjalankan runtime Python.';
    } finally {
      state.isRunning = false;
      els.btnRunCode.disabled = false;
      els.btnTestCode.disabled = false;
    }
  }

  function renderTestResults(result, lesson) {
    var list = result.tests || [];
    els.testResultsList.innerHTML = '';

    if (!result.ok) {
      els.testSummaryChip.dataset.state = 'fail';
      els.testSummaryChip.textContent = 'Error Runtime';
      var liErr = document.createElement('li');
      liErr.className = 'test-item';
      liErr.dataset.pass = 'false';
      liErr.innerHTML = '<span>Perbaiki error Python terlebih dahulu sebelum uji kasus dinilai.</span><span class="test-badge">GAGAL</span>';
      els.testResultsList.appendChild(liErr);
      return;
    }

    var passedCount = 0;
    list.forEach(function (t) {
      if (t.passed) passedCount++;
      var li = document.createElement('li');
      li.className = 'test-item';
      li.dataset.pass = t.passed ? 'true' : 'false';

      var labelWrap = document.createElement('div');
      var title = document.createElement('div');
      title.textContent = t.label;
      labelWrap.appendChild(title);

      if (!t.passed && t.detail) {
        var detail = document.createElement('small');
        detail.style.color = 'var(--text-muted)';
        detail.textContent = t.detail;
        labelWrap.appendChild(detail);
      }

      var badge = document.createElement('span');
      badge.className = 'test-badge';
      badge.textContent = t.passed ? 'LULUS' : 'BELUM';

      li.appendChild(labelWrap);
      li.appendChild(badge);
      els.testResultsList.appendChild(li);
    });

    var allPassed = list.length > 0 && passedCount === list.length;
    els.testSummaryChip.dataset.state = allPassed ? 'pass' : 'fail';
    els.testSummaryChip.textContent = passedCount + ' / ' + list.length + ' uji lulus';

    if (allPassed) {
      state.completedIds[lesson.id] = true;
      saveJson(STORAGE_PREFIX + 'completed', state.completedIds);
      els.lessonPassBadge.dataset.passed = 'true';
      els.lessonPassBadge.textContent = 'Lulus';
      renderSyllabus();
      updateProgressBar();
    }
  }

  els.btnRunCode.addEventListener('click', function () {
    executeLessonCode(false);
  });

  els.btnTestCode.addEventListener('click', function () {
    executeLessonCode(true);
  });

  // Restore last visited lesson index
  var savedIndex = loadJson(STORAGE_PREFIX + 'last_index', 0);
  if (typeof savedIndex === 'number' && savedIndex >= 0 && savedIndex < flatLessons.length) {
    state.currentIndex = savedIndex;
  }

  syncThemeLabel();
  renderLessonContent();

  // Warm up Pyodide in background after initial render (non-blocking)
  if (window.PyodideRunner) {
    window.PyodideRunner.ensureReady(setPyodideUi).catch(function () {});
  }
})();
