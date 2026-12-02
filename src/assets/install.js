/* =========================================================
   心愿清单 · 初始化交互
   ========================================================= */

(function () {
    'use strict';

    var form = document.getElementById('setup-form');
    var testButton = document.getElementById('test-db-btn');
    var initButton = document.getElementById('init-btn');
    var passwordInput = document.getElementById('db-password');
    var passwordToggle = document.getElementById('toggle-password');

    var modal = document.getElementById('setup-modal');
    var modalPanel = modal ? modal.querySelector('.setup-modal__panel') : null;
    var modalBadge = document.getElementById('modal-badge');
    var modalBadgeIcon = document.getElementById('modal-badge-icon');
    var modalKicker = document.getElementById('modal-kicker');
    var modalTitle = document.getElementById('modal-title');
    var modalMessage = document.getElementById('modal-message');
    var modalError = document.getElementById('modal-error');
    var progressBox = document.getElementById('init-progress');
    var stepElements = Array.prototype.slice.call(document.querySelectorAll('.progress-step'));
    var detailsBox = document.getElementById('test-details');
    var detailsList = document.getElementById('details-list');
    var enterSite = document.getElementById('enter-site');
    var closeButton = document.getElementById('modal-close-btn');
    var closeIconButton = document.getElementById('modal-close');
    var dismissTargets = Array.prototype.slice.call(document.querySelectorAll('[data-modal-dismiss]'));

    if (!form || !modal) {
        return;
    }

    var defaultStepCopy = stepElements.map(function (step) {
        var detail = step.querySelector('.progress-step__body small');
        return {
            detail: detail ? detail.textContent : ''
        };
    });

    var state = {
        busy: false,
        completed: false,
        redirectUrl: 'index.php',
        redirectTimer: null,
        lastFocus: null
    };

    var badgeIcons = {
        loading: '#i-loader',
        success: '#i-check-circle',
        error: '#i-alert'
    };

    function setBadge(type) {
        if (!modalBadge || !modalBadgeIcon) {
            return;
        }
        modalBadge.setAttribute('data-state', type);
        modalBadgeIcon.setAttribute('href', badgeIcons[type] || badgeIcons.loading);
    }

    function setBusy(busy) {
        state.busy = busy;
        modal.setAttribute('data-busy', busy ? 'true' : 'false');
        closeButton.disabled = busy;
        closeIconButton.disabled = busy;
    }

    function setButtonLoading(button, loading) {
        if (!button) {
            return;
        }
        button.classList.toggle('is-loading', loading);
        button.disabled = loading;
    }

    function setStepStatus(step, status, statusText, detailText) {
        step.setAttribute('data-status', status);
        var statusNode = step.querySelector('.progress-step__status');
        if (statusNode) {
            statusNode.textContent = statusText;
        }
        if (typeof detailText === 'string') {
            var detailNode = step.querySelector('.progress-step__body small');
            if (detailNode) {
                detailNode.textContent = detailText;
                detailNode.setAttribute('title', detailText);
            }
        }
    }

    function resetSteps() {
        stepElements.forEach(function (step, index) {
            setStepStatus(step, 'pending', '等待', defaultStepCopy[index].detail);
        });
    }

    function clearModalError() {
        modalError.hidden = true;
        modalError.textContent = '';
    }

    function showModalError(message) {
        modalError.hidden = false;
        modalError.textContent = message;
    }

    function clearDetails() {
        while (detailsList.firstChild) {
            detailsList.removeChild(detailsList.firstChild);
        }
        detailsBox.hidden = true;
    }

    function renderDetails(details) {
        while (detailsList.firstChild) {
            detailsList.removeChild(detailsList.firstChild);
        }
        if (!details || typeof details !== 'object') {
            detailsBox.hidden = true;
            return;
        }

        Object.keys(details).forEach(function (key) {
            var row = document.createElement('div');
            var term = document.createElement('dt');
            var value = document.createElement('dd');
            term.textContent = key;
            value.textContent = String(details[key]);
            row.appendChild(term);
            row.appendChild(value);
            detailsList.appendChild(row);
        });

        detailsBox.hidden = false;
    }

    function openModal(config) {
        state.lastFocus = document.activeElement;
        clearModalError();
        clearDetails();
        resetSteps();

        progressBox.hidden = true;
        enterSite.hidden = true;
        closeButton.textContent = '关闭';
        closeButton.disabled = false;

        setBadge(config.badge || 'loading');
        modalKicker.textContent = config.kicker || '请稍候';
        modalTitle.textContent = config.title || '正在处理';
        modalMessage.textContent = config.message || '请稍候。';

        setBusy(Boolean(config.busy));

        modal.hidden = false;
        document.body.classList.add('modal-open');

        window.requestAnimationFrame(function () {
            if (modalPanel) {
                modalPanel.focus();
            }
        });
    }

    function closeModal(force) {
        if (state.busy && !force) {
            return;
        }

        if (state.completed) {
            window.location.href = state.redirectUrl || 'index.php';
            return;
        }

        if (state.redirectTimer) {
            window.clearTimeout(state.redirectTimer);
            state.redirectTimer = null;
        }

        modal.hidden = true;
        document.body.classList.remove('modal-open');
        setBusy(false);

        if (state.lastFocus && typeof state.lastFocus.focus === 'function') {
            state.lastFocus.focus();
        }
    }

    function completeInitialization(message, redirectUrl) {
        state.completed = true;
        state.redirectUrl = redirectUrl || 'index.php';
        setBusy(false);

        stepElements.forEach(function (step) {
            if (step.getAttribute('data-status') !== 'error') {
                setStepStatus(step, 'done', '完成');
            }
        });

        setBadge('success');
        modalKicker.textContent = '全部完成';
        modalTitle.textContent = '初始化完成';
        modalMessage.textContent = message || 'config.php 已生成，马上带你进入心愿清单。';
        enterSite.hidden = false;
        closeButton.textContent = '进入心愿清单';
        setBusy(false);

        state.redirectTimer = window.setTimeout(function () {
            window.location.href = state.redirectUrl;
        }, 1700);
    }

    function readDatabaseForm() {
        return {
            db_host: form.elements.db_host.value.trim(),
            db_port: form.elements.db_port.value.trim(),
            db_name: form.elements.db_name.value.trim(),
            db_user: form.elements.db_user.value.trim(),
            db_password: form.elements.db_password.value,
            csrf_token: form.elements.csrf_token.value
        };
    }

    async function apiRequest(action, extra) {
        var params = new URLSearchParams(readDatabaseForm());
        params.set('action', action);

        if (extra) {
            Object.keys(extra).forEach(function (key) {
                params.set(key, String(extra[key]));
            });
        }

        var response;
        try {
            response = await fetch('install_api.php', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: params
            });
        } catch (networkError) {
            throw new Error('网络连接失败，请检查网络后重试。');
        }

        var payload = null;
        try {
            payload = await response.json();
        } catch (parseError) {
            payload = null;
        }

        if (!payload) {
            throw new Error('服务器返回了无法解析的响应（HTTP ' + response.status + '），请稍后重试。');
        }

        if (!response.ok || !payload.ok) {
            var error = new Error(payload.message || '操作失败，请稍后重试。');
            error.payload = payload;
            error.status = response.status;
            throw error;
        }

        return payload;
    }

    function validateForm() {
        if (!form.reportValidity()) {
            return false;
        }
        return true;
    }

    async function testDatabase() {
        if (!validateForm()) {
            return;
        }

        setButtonLoading(testButton, true);
        initButton.disabled = true;

        openModal({
            badge: 'loading',
            kicker: '数据库测试',
            title: '正在测试连接',
            message: '正在验证数据库主机、端口、数据库名与账号密码。',
            busy: true
        });

        try {
            var result = await apiRequest('test');
            setBusy(false);
            setBadge('success');
            modalKicker.textContent = '连接成功';
            modalTitle.textContent = '数据库连通了';
            modalMessage.textContent = result.message || '数据库连接成功，可以开始初始化。';
            renderDetails(result.details);
            closeButton.textContent = '关闭';
        } catch (error) {
            setBusy(false);
            setBadge('error');
            modalKicker.textContent = '连接失败';
            modalTitle.textContent = '暂时连不上数据库';
            modalMessage.textContent = '请根据下面的原因检查数据库配置，然后重新测试。';
            showModalError(error.message || '数据库连接失败。');
            closeButton.textContent = '关闭';
        } finally {
            setButtonLoading(testButton, false);
            initButton.disabled = false;
        }
    }

    async function initializeSite() {
        if (!validateForm()) {
            return;
        }

        if (state.redirectTimer) {
            window.clearTimeout(state.redirectTimer);
            state.redirectTimer = null;
        }

        setButtonLoading(initButton, true);
        testButton.disabled = true;
        modalError.hidden = true;
        clearDetails();

        openModal({
            badge: 'loading',
            kicker: '分步初始化',
            title: '正在初始化站点',
            message: '共 4 个步骤，请保持页面打开，不要关闭浏览器。',
            busy: true
        });

        progressBox.hidden = false;
        resetSteps();

        var stepPrompts = [
            '正在连接数据库…',
            '正在创建数据表 wish_items…',
            '正在检查 uploads 上传目录…',
            '正在写入 config.php…'
        ];

        try {
            for (var stepNumber = 1; stepNumber <= 4; stepNumber += 1) {
                var currentStep = stepElements[stepNumber - 1];
                setStepStatus(currentStep, 'running', '进行中');
                modalMessage.textContent = stepPrompts[stepNumber - 1];

                var result = await apiRequest('init_step', { step: stepNumber });

                setStepStatus(currentStep, 'done', '完成', result.message || '完成');
            }

            completeInitialization('config.php 已生成，马上带你进入心愿清单。', 'index.php');
        } catch (error) {
            setBusy(false);
            setBadge('error');
            modalKicker.textContent = '已暂停';
            modalTitle.textContent = '初始化没有完成';

            var alreadyInstalled = error.payload && error.payload.code === 'already_installed';
            if (alreadyInstalled) {
                var redirect = (error.payload && error.payload.redirect) || 'index.php';
                completeInitialization('站点已经完成初始化，正在进入心愿清单。', redirect);
                return;
            }

            var runningStep = stepElements.filter(function (step) {
                return step.getAttribute('data-status') === 'running';
            })[0];

            if (runningStep) {
                setStepStatus(runningStep, 'error', '失败');
            }

            modalMessage.textContent = '已在出错的步骤暂停。请根据下面的原因调整后，再次点击「开始初始化」。';
            showModalError(error.message || '初始化失败，请重试。');
            closeButton.textContent = '关闭';
        } finally {
            setButtonLoading(initButton, false);
            testButton.disabled = false;
        }
    }

    if (passwordToggle && passwordInput) {
        passwordToggle.addEventListener('click', function () {
            var showing = passwordInput.type === 'text';
            passwordInput.type = showing ? 'password' : 'text';
            passwordToggle.textContent = showing ? '显示' : '隐藏';
            passwordToggle.setAttribute('aria-pressed', showing ? 'false' : 'true');
        });
    }

    testButton.addEventListener('click', testDatabase);

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        initializeSite();
    });

    dismissTargets.forEach(function (target) {
        target.addEventListener('click', function () {
            closeModal(false);
        });
    });

    document.addEventListener('keydown', function (event) {
        if (modal.hidden) {
            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            closeModal(false);
            return;
        }

        if (event.key !== 'Tab' || !modalPanel) {
            return;
        }

        var focusable = modalPanel.querySelectorAll(
            'a[href], button:not([disabled]), input:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
        );
        var visibleFocusable = Array.prototype.filter.call(focusable, function (element) {
            return element.offsetParent !== null;
        });

        if (visibleFocusable.length === 0) {
            event.preventDefault();
            modalPanel.focus();
            return;
        }

        var first = visibleFocusable[0];
        var last = visibleFocusable[visibleFocusable.length - 1];

        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });

    window.addEventListener('beforeunload', function () {
        if (state.redirectTimer) {
            window.clearTimeout(state.redirectTimer);
        }
    });
})();
