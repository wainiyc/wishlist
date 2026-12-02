/* =========================================================
   心愿清单 · 主界面交互
   ========================================================= */

(function () {
    'use strict';

    function byId(id) {
        return document.getElementById(id);
    }

    function all(selector, root) {
        return Array.prototype.slice.call((root || document).querySelectorAll(selector));
    }

    function init() {
        var body = document.body;
        var csrfMeta = document.querySelector('meta[name="csrf-token"]');
        var todayMeta = document.querySelector('meta[name="today"]');
        var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
        var today = todayMeta ? todayMeta.getAttribute('content') : '';

        var tabs = all('.tab[data-tab-target]');
        var panels = all('.tab-panel[data-tab-panel]');
        var activeTab = body.getAttribute('data-active-tab') === 'purchased' ? 'purchased' : 'wishlist';

        var itemModal = byId('item-modal');
        var purchaseModal = byId('purchase-modal');
        var confirmModal = byId('confirm-modal');
        var itemForm = byId('item-form');
        var purchaseForm = byId('purchase-form');
        var itemSubmit = byId('item-submit');
        var purchaseSubmit = byId('purchase-submit');

        var itemFormError = byId('item-form-error');
        var purchaseFormError = byId('purchase-form-error');
        var itemImageInput = byId('item-image-input');
        var itemImagePreview = byId('item-image-preview');
        var itemImagePreviewImg = byId('item-image-preview-img');
        var itemImagePreviewTitle = byId('item-image-preview-title');
        var itemImagePreviewHint = byId('item-image-preview-hint');
        var itemFileTitle = byId('item-file-title');
        var itemFileNote = byId('item-file-note');

        var toast = byId('toast');
        var toastIconUse = toast ? toast.querySelector('.toast__icon use') : null;
        var toastMessage = byId('toast-message');
        var flashData = byId('flash-data');

        var imageViewer = byId('image-viewer');
        var imageViewerImg = byId('image-viewer-img');
        var imageViewerClose = byId('image-viewer-close');

        var confirmTitle = byId('confirm-title');
        var confirmMessage = byId('confirm-message');
        var confirmCancel = byId('confirm-cancel');
        var confirmOk = byId('confirm-ok');

        if (!itemForm || !purchaseForm) {
            return;
        }

        var state = {
            modalReturnFocus: null,
            confirmResolver: null,
            previewUrl: null,
            existingImage: null,
            toastTimer: null,
            toastHideTimer: null,
            viewerReturnFocus: null,
            submitting: false
        };

        /* ---------- 通用工具 ---------- */

        function apiRequest(formData) {
            if (csrfToken) {
                formData.set('csrf_token', csrfToken);
            }

            return fetch('api.php', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            }).catch(function () {
                throw new Error('网络连接失败，请检查网络后重试。');
            }).then(function (response) {
                return response.text().then(function (text) {
                    var payload = null;
                    try {
                        payload = JSON.parse(text);
                    } catch (error) {
                        payload = null;
                    }

                    if (!payload || !response.ok || payload.ok !== true) {
                        var message = payload && payload.message
                            ? payload.message
                            : '服务器返回了异常响应（HTTP ' + response.status + '）。';
                        var requestError = new Error(message);
                        requestError.status = response.status;
                        requestError.payload = payload;
                        throw requestError;
                    }

                    return payload;
                });
            });
        }

        function setButtonLoading(button, loading) {
            if (!button) {
                return;
            }
            button.classList.toggle('is-loading', loading);
            button.disabled = loading;
            button.setAttribute('aria-busy', loading ? 'true' : 'false');
        }

        function showFormError(container, message) {
            if (!container) {
                return;
            }
            var textNode = container.querySelector('span');
            if (textNode) {
                textNode.textContent = message;
            } else {
                container.textContent = message;
            }
            container.hidden = false;
            if (typeof container.scrollIntoView === 'function') {
                container.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            }
        }

        function clearFormError(container) {
            if (!container) {
                return;
            }
            container.hidden = true;
            var textNode = container.querySelector('span');
            if (textNode) {
                textNode.textContent = '';
            }
        }

        function syncBodyLock() {
            var hasModal = document.querySelector('.modal:not([hidden])') !== null;
            var viewerOpen = imageViewer && !imageViewer.hidden;
            body.classList.toggle('modal-open', hasModal || viewerOpen);
        }

        function getOpenModals() {
            return all('.modal').filter(function (modal) {
                return !modal.hidden;
            });
        }

        function focusInitial(modal) {
            var target = null;

            if (modal === confirmModal) {
                target = confirmCancel;
            } else if (modal === itemModal) {
                target = byId('item-name');
            } else if (modal === purchaseModal) {
                target = byId('purchase-date');
            }

            if (!target) {
                target = modal.querySelector('.modal__sheet');
            }

            if (target && typeof target.focus === 'function') {
                target.focus();
            }
        }

        function openModal(modal, trigger) {
            if (!modal) {
                return;
            }

            getOpenModals().forEach(function (open) {
                if (open !== modal) {
                    open.hidden = true;
                    open.setAttribute('aria-hidden', 'true');
                }
            });

            state.modalReturnFocus = trigger || document.activeElement;
            modal.hidden = false;
            modal.setAttribute('aria-hidden', 'false');
            syncBodyLock();

            window.requestAnimationFrame(function () {
                focusInitial(modal);
            });
        }

        function closeModal(modal, restoreFocus) {
            if (!modal || modal.hidden) {
                return;
            }

            modal.hidden = true;
            modal.setAttribute('aria-hidden', 'true');

            if (modal === itemModal) {
                resetImagePreview();
            }

            syncBodyLock();

            if (restoreFocus !== false && state.modalReturnFocus && typeof state.modalReturnFocus.focus === 'function') {
                state.modalReturnFocus.focus();
            }
        }

        function hideToast() {
            if (!toast) {
                return;
            }
            if (state.toastTimer) {
                window.clearTimeout(state.toastTimer);
                state.toastTimer = null;
            }
            toast.classList.remove('is-visible');
            state.toastHideTimer = window.setTimeout(function () {
                toast.hidden = true;
            }, 220);
        }

        function showToast(type, message) {
            if (!toast || !toastMessage) {
                return;
            }

            if (state.toastTimer) {
                window.clearTimeout(state.toastTimer);
            }
            if (state.toastHideTimer) {
                window.clearTimeout(state.toastHideTimer);
                state.toastHideTimer = null;
            }

            var normalizedType = type === 'error' || type === 'info' ? type : 'success';
            toast.setAttribute('data-type', normalizedType);
            toastMessage.textContent = message;
            toast.hidden = false;

            if (toastIconUse) {
                var iconName = normalizedType === 'error' ? 'alert' : (normalizedType === 'info' ? 'info' : 'check-circle');
                toastIconUse.setAttribute('href', '#i-' + iconName);
            }

            window.requestAnimationFrame(function () {
                toast.classList.add('is-visible');
            });

            state.toastTimer = window.setTimeout(hideToast, 3400);
        }

        /* ---------- 分类切换 ---------- */

        function switchTab(tabName, updateUrl, moveFocus) {
            if (tabName !== 'wishlist' && tabName !== 'purchased') {
                return;
            }

            activeTab = tabName;
            body.setAttribute('data-active-tab', tabName);

            tabs.forEach(function (tab) {
                var active = tab.getAttribute('data-tab-target') === tabName;
                tab.classList.toggle('is-active', active);
                tab.setAttribute('aria-selected', active ? 'true' : 'false');
                tab.setAttribute('tabindex', active ? '0' : '-1');
                if (active && moveFocus) {
                    tab.focus();
                }
            });

            panels.forEach(function (panel) {
                var active = panel.getAttribute('data-tab-panel') === tabName;
                panel.hidden = !active;
            });

            if (updateUrl) {
                var url = new URL(window.location.href);
                if (tabName === 'purchased') {
                    url.searchParams.set('tab', 'purchased');
                } else {
                    url.searchParams.delete('tab');
                }
                window.history.replaceState({}, '', url.pathname + url.search + url.hash);
            }
        }

        tabs.forEach(function (tab, index) {
            tab.addEventListener('click', function () {
                switchTab(tab.getAttribute('data-tab-target'), true, false);
            });

            tab.addEventListener('keydown', function (event) {
                var nextIndex = null;
                if (event.key === 'ArrowLeft') {
                    nextIndex = (index - 1 + tabs.length) % tabs.length;
                } else if (event.key === 'ArrowRight') {
                    nextIndex = (index + 1) % tabs.length;
                } else if (event.key === 'Home') {
                    nextIndex = 0;
                } else if (event.key === 'End') {
                    nextIndex = tabs.length - 1;
                }

                if (nextIndex !== null) {
                    event.preventDefault();
                    switchTab(tabs[nextIndex].getAttribute('data-tab-target'), true, true);
                }
            });
        });

        all('.js-switch-tab').forEach(function (button) {
            button.addEventListener('click', function () {
                switchTab(button.getAttribute('data-target') || 'wishlist', true, false);
            });
        });

        switchTab(activeTab, false, false);

        /* ---------- 图片预览 ---------- */

        function revokePreviewUrl() {
            if (state.previewUrl) {
                URL.revokeObjectURL(state.previewUrl);
                state.previewUrl = null;
            }
        }

        function showPreviewImage(src, title, hint) {
            itemImagePreview.hidden = false;
            itemImagePreviewImg.classList.remove('is-hidden');
            itemImagePreviewImg.src = src;
            itemImagePreviewTitle.textContent = title;
            itemImagePreviewHint.textContent = hint;
        }

        function resetImagePreview() {
            revokePreviewUrl();
            if (itemImagePreview) {
                itemImagePreview.hidden = true;
            }
            if (itemImagePreviewImg) {
                itemImagePreviewImg.classList.remove('is-hidden');
                itemImagePreviewImg.removeAttribute('src');
            }
            if (itemImagePreviewTitle) {
                itemImagePreviewTitle.textContent = '当前图片';
            }
            if (itemImagePreviewHint) {
                itemImagePreviewHint.textContent = '选择新图片后会替换';
            }
            if (itemFileTitle) {
                itemFileTitle.textContent = '点击选择图片';
            }
            if (itemFileNote) {
                itemFileNote.textContent = '格式与大小不限';
            }
            state.existingImage = null;
        }

        function formatFileSize(bytes) {
            if (!bytes || bytes < 1024) {
                return (bytes || 0) + ' B';
            }
            if (bytes < 1024 * 1024) {
                return (bytes / 1024).toFixed(1) + ' KB';
            }
            if (bytes < 1024 * 1024 * 1024) {
                return (bytes / 1024 / 1024).toFixed(1) + ' MB';
            }
            return (bytes / 1024 / 1024 / 1024).toFixed(1) + ' GB';
        }

        function previewSelectedFile(file) {
            revokePreviewUrl();

            if (!file) {
                itemFileTitle.textContent = '点击选择图片';
                itemFileNote.textContent = state.existingImage
                    ? '不选择新图片则保留当前图片'
                    : '格式与大小不限';

                if (state.existingImage) {
                    showPreviewImage(state.existingImage, '当前图片', '选择新图片后会替换');
                    itemImagePreviewImg.setAttribute('alt', '当前心愿图片');
                } else {
                    itemImagePreview.hidden = true;
                }
                return;
            }

            itemFileTitle.textContent = '已选择图片';
            itemFileNote.textContent = file.name + ' · ' + formatFileSize(file.size);
            itemFileNote.setAttribute('title', file.name);
            itemImagePreview.hidden = false;
            itemImagePreviewTitle.textContent = '新图片预览';
            itemImagePreviewHint.textContent = '保存后会替换当前图片';
            itemImagePreviewImg.classList.remove('is-hidden');
            itemImagePreviewImg.setAttribute('alt', '新选择的图片预览');

            state.previewUrl = URL.createObjectURL(file);
            itemImagePreviewImg.src = state.previewUrl;
        }

        if (itemImagePreviewImg) {
            itemImagePreviewImg.addEventListener('error', function () {
                itemImagePreviewImg.classList.add('is-hidden');
                itemImagePreviewTitle.textContent = '已选择文件';
                itemImagePreviewHint.textContent = '该文件暂不支持预览，但仍会正常上传';
            });
        }

        if (itemImageInput) {
            itemImageInput.addEventListener('change', function () {
                var file = itemImageInput.files && itemImageInput.files.length > 0
                    ? itemImageInput.files[0]
                    : null;
                previewSelectedFile(file);
            });
        }

        /* ---------- 添加 / 编辑心愿 ---------- */

        function safeImagePath(path) {
            return typeof path === 'string' && /^uploads\/[A-Za-z0-9][A-Za-z0-9._-]*$/.test(path)
                ? path
                : null;
        }

        function openNewItemModal(trigger) {
            if (activeTab !== 'wishlist') {
                switchTab('wishlist', true, false);
            }

            itemForm.reset();
            clearFormError(itemFormError);
            resetImagePreview();
            setButtonLoading(itemSubmit, false);
            state.submitting = false;

            byId('item-action').value = 'create';
            byId('item-id').value = '';
            byId('item-record-date').value = today;
            byId('item-modal-kicker').textContent = 'NEW WISH';
            byId('item-modal-title').textContent = '添加心愿';
            itemSubmit.querySelector('.btn__label').textContent = '保存心愿';
            itemImageInput.required = true;
            state.existingImage = null;

            openModal(itemModal, trigger);
        }

        function openEditItemModal(data, trigger) {
            if (!data || !data.id) {
                showToast('error', '无法读取这条心愿，请刷新页面后重试。');
                return;
            }

            itemForm.reset();
            clearFormError(itemFormError);
            resetImagePreview();
            setButtonLoading(itemSubmit, false);
            state.submitting = false;

            byId('item-action').value = 'update';
            byId('item-id').value = String(data.id);
            byId('item-name').value = data.name || '';
            byId('item-price').value = data.price || '';
            byId('item-record-date').value = data.record_date || today;
            byId('item-remark').value = data.remark || '';
            byId('item-modal-kicker').textContent = 'EDIT WISH';
            byId('item-modal-title').textContent = '编辑心愿';
            itemSubmit.querySelector('.btn__label').textContent = '保存修改';

            var imagePath = safeImagePath(data.image_path);
            state.existingImage = imagePath;
            itemImageInput.required = !imagePath;

            if (imagePath) {
                showPreviewImage(imagePath, '当前图片', '选择新图片后会替换');
                itemImagePreviewImg.setAttribute('alt', '当前心愿图片');
                itemFileNote.textContent = '不选择新图片则保留当前图片';
            } else {
                itemImagePreview.hidden = true;
                itemFileNote.textContent = '格式与大小不限';
            }

            openModal(itemModal, trigger);
        }

        all('.js-add-item').forEach(function (button) {
            button.addEventListener('click', function () {
                openNewItemModal(button);
            });
        });

        all('.js-edit-item').forEach(function (button) {
            button.addEventListener('click', function () {
                var data = null;
                try {
                    data = JSON.parse(button.getAttribute('data-payload') || '{}');
                } catch (error) {
                    data = null;
                }
                openEditItemModal(data, button);
            });
        });

        itemForm.addEventListener('submit', function (event) {
            event.preventDefault();
            if (state.submitting) {
                return;
            }

            clearFormError(itemFormError);
            state.submitting = true;
            setButtonLoading(itemSubmit, true);

            var formData = new FormData(itemForm);

            apiRequest(formData).then(function () {
                window.location.reload();
            }).catch(function (error) {
                state.submitting = false;
                setButtonLoading(itemSubmit, false);
                showFormError(itemFormError, error.message || '保存失败，请重试。');
            });
        });

        /* ---------- 标记已购买 ---------- */

        all('.js-purchase-item').forEach(function (button) {
            button.addEventListener('click', function () {
                purchaseForm.reset();
                clearFormError(purchaseFormError);
                setButtonLoading(purchaseSubmit, false);
                state.submitting = false;

                byId('purchase-id').value = button.getAttribute('data-id') || '';
                byId('purchase-item-name').textContent = button.getAttribute('data-name') || '心愿';
                byId('purchase-date').value = today;
                byId('purchase-source').value = '';

                openModal(purchaseModal, button);
            });
        });

        purchaseForm.addEventListener('submit', function (event) {
            event.preventDefault();
            if (state.submitting) {
                return;
            }

            clearFormError(purchaseFormError);
            state.submitting = true;
            setButtonLoading(purchaseSubmit, true);

            var formData = new FormData(purchaseForm);

            apiRequest(formData).then(function () {
                window.location.reload();
            }).catch(function (error) {
                state.submitting = false;
                setButtonLoading(purchaseSubmit, false);
                showFormError(purchaseFormError, error.message || '操作失败，请重试。');
            });
        });

        /* ---------- 删除 / 移回 ---------- */

        function finishConfirm(value) {
            var resolver = state.confirmResolver;
            state.confirmResolver = null;
            closeModal(confirmModal, true);
            if (resolver) {
                resolver(value);
            }
        }

        function openConfirm(options) {
            return new Promise(function (resolve) {
                if (state.confirmResolver) {
                    state.confirmResolver(false);
                    state.confirmResolver = null;
                }

                state.confirmResolver = resolve;
                confirmTitle.textContent = options.title || '确认操作？';
                confirmMessage.textContent = options.message || '此操作无法撤销。';
                confirmOk.textContent = options.confirmText || '确认';
                confirmOk.className = 'btn ' + (options.danger === false ? 'btn--primary' : 'btn--danger');
                confirmCancel.textContent = options.cancelText || '取消';

                openModal(confirmModal, options.trigger || document.activeElement);
            });
        }

        all('.js-delete-item').forEach(function (button) {
            button.addEventListener('click', function () {
                var name = button.getAttribute('data-name') || '这条记录';
                var kind = button.getAttribute('data-kind');
                var isPurchased = kind === 'purchased';

                openConfirm({
                    title: isPurchased ? '删除已购买记录？' : '删除这个心愿？',
                    message: '「' + name + '」' + (isPurchased
                        ? '的记录和图片会一起删除，已花费总额将重新计算，删除后无法恢复。'
                        : '会从心愿清单中移除，图片也会一起删除，删除后无法恢复。'),
                    confirmText: '确认删除',
                    trigger: button
                }).then(function (confirmed) {
                    if (!confirmed) {
                        return;
                    }

                    button.disabled = true;
                    button.classList.add('is-loading');

                    var formData = new FormData();
                    formData.set('action', 'delete');
                    formData.set('id', button.getAttribute('data-id') || '');

                    apiRequest(formData).then(function () {
                        window.location.reload();
                    }).catch(function (error) {
                        button.disabled = false;
                        button.classList.remove('is-loading');
                        showToast('error', error.message || '删除失败，请重试。');
                    });
                });
            });
        });

        all('.js-restore-item').forEach(function (button) {
            button.addEventListener('click', function () {
                var formData = new FormData();
                formData.set('action', 'restore');
                formData.set('id', button.getAttribute('data-id') || '');

                button.disabled = true;
                button.classList.add('is-loading');

                apiRequest(formData).then(function () {
                    window.location.reload();
                }).catch(function (error) {
                    button.disabled = false;
                    button.classList.remove('is-loading');
                    showToast('error', error.message || '操作失败，请重试。');
                });
            });
        });

        confirmCancel.addEventListener('click', function () {
            finishConfirm(false);
        });

        confirmOk.addEventListener('click', function () {
            finishConfirm(true);
        });

        all('[data-confirm-cancel]').forEach(function (element) {
            element.addEventListener('click', function () {
                finishConfirm(false);
            });
        });

        /* ---------- 弹窗关闭 / 键盘 ---------- */

        all('[data-modal-close]').forEach(function (button) {
            button.addEventListener('click', function () {
                var modalId = button.getAttribute('data-modal-close');
                var modal = modalId ? byId(modalId) : null;
                if (modal) {
                    closeModal(modal, true);
                }
            });
        });

        /* ---------- 查看大图 ---------- */

        function closeImageViewer() {
            if (!imageViewer || imageViewer.hidden) {
                return;
            }
            imageViewer.hidden = true;
            imageViewer.removeAttribute('aria-hidden');
            imageViewerImg.removeAttribute('src');
            syncBodyLock();

            if (state.viewerReturnFocus && typeof state.viewerReturnFocus.focus === 'function') {
                state.viewerReturnFocus.focus();
            }
        }

        function openImageViewer(src, trigger) {
            if (!imageViewer || !src) {
                return;
            }
            state.viewerReturnFocus = trigger || document.activeElement;
            imageViewerImg.src = src;
            imageViewerImg.setAttribute('alt', trigger && trigger.getAttribute('aria-label')
                ? trigger.getAttribute('aria-label')
                : '心愿图片大图');
            imageViewer.hidden = false;
            imageViewer.setAttribute('aria-hidden', 'false');
            syncBodyLock();
            window.requestAnimationFrame(function () {
                imageViewerClose.focus();
            });
        }

        all('.js-view-image').forEach(function (button) {
            button.addEventListener('click', function () {
                var src = button.getAttribute('data-src');
                if (src) {
                    openImageViewer(src, button);
                }
            });
        });

        function markBrokenImage(image) {
            var media = image.closest('.item-card__media');
            if (media) {
                media.classList.add('has-broken-image');
                media.disabled = true;
                media.removeAttribute('data-src');
            }
        }

        all('.js-item-image').forEach(function (image) {
            image.addEventListener('error', function () {
                markBrokenImage(image);
            });
        });

        if (imageViewerClose) {
            imageViewerClose.addEventListener('click', closeImageViewer);
        }

        if (imageViewer) {
            imageViewer.addEventListener('click', function (event) {
                if (event.target === imageViewer) {
                    closeImageViewer();
                }
            });
        }

        /* ---------- 全局键盘事件 ---------- */

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                if (imageViewer && !imageViewer.hidden) {
                    event.preventDefault();
                    closeImageViewer();
                    return;
                }

                if (confirmModal && !confirmModal.hidden) {
                    event.preventDefault();
                    finishConfirm(false);
                    return;
                }

                var openModals = getOpenModals();
                if (openModals.length > 0) {
                    event.preventDefault();
                    closeModal(openModals[openModals.length - 1], true);
                    return;
                }
            }

            if (event.key !== 'Tab') {
                return;
            }

            var topModal = null;
            var openModals = getOpenModals();
            if (openModals.length > 0) {
                topModal = openModals[openModals.length - 1];
            } else if (imageViewer && !imageViewer.hidden) {
                topModal = imageViewer;
            }

            if (!topModal) {
                return;
            }

            var focusable = all(
                'a[href], button:not([disabled]), input:not([disabled]), textarea:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])',
                topModal
            ).filter(function (element) {
                return element.offsetParent !== null;
            });

            if (focusable.length === 0) {
                event.preventDefault();
                topModal.focus();
                return;
            }

            var first = focusable[0];
            var last = focusable[focusable.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        });

        /* ---------- 页面加载提示 ---------- */

        if (flashData) {
            var flashType = flashData.getAttribute('data-type') || 'success';
            var flashMessage = flashData.getAttribute('data-message') || '';
            if (flashMessage !== '') {
                window.setTimeout(function () {
                    showToast(flashType, flashMessage);
                }, 180);
            }
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
