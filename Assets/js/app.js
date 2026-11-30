(function () {
    'use strict';

    var DD = window.DD || {};
    var toastEl = null;
    var toastTimer = null;
    var toastLast = { message: '', type: '', at: 0 };

    /**
     * 轻提示
     * @param {string} message 文案
     * @param {string} [type] success | error
     */
    function toast(message, type) {
        var key = String(message || '');
        var now = Date.now();
        // 同文案同类型 1 秒内不重复弹出
        if (key === toastLast.message && (type || '') === toastLast.type && now - toastLast.at < 1000) {
            return;
        }
        toastLast = { message: key, type: type || '', at: now };

        if (!toastEl) {
            toastEl = document.createElement('div');
            toastEl.className = 'dd-toast';
            document.body.appendChild(toastEl);
        }
        toastEl.textContent = message;
        toastEl.className = 'dd-toast is-on' + (type ? ' is-' + type : '');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () {
            toastEl.classList.remove('is-on');
        }, 2400);
    }

    function escapeHtml(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function request(path, options) {
        var opts = options || {};
        return fetch(DD.apiBase + path, {
            method: opts.method || 'GET',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': DD.csrf || '',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin',
            body: opts.body ? JSON.stringify(opts.body) : undefined
        }).then(function (response) {
            return response.json().catch(function () {
                return { code: 50000, message: '服务返回异常（HTTP ' + response.status + '）' };
            });
        });
    }

    /* ---------------- 额度 ---------------- */

    function quotaText(quota) {
        if (!quota) return '';
        if (quota.free_left > 0) {
            return '今日免费余 <strong>' + quota.free_left + '</strong> 次 / 共 ' + quota.free_limit + ' 次';
        }
        if (quota.need_login) {
            return '今日免费次数已用完，<strong>登录后可续签</strong>';
        }
        return '今日免费次数已用完，续签消耗 <strong>' + quota.point_cost + '</strong> 积分';
    }

    function applyQuota(quota) {
        document.querySelectorAll('[data-dd-quota]').forEach(function (node) {
            var methodKey = node.getAttribute('data-dd-method');
            if (methodKey && quota && quota[methodKey]) {
                node.innerHTML = quotaText(quota[methodKey]);
                return;
            }
            if (!methodKey) {
                node.innerHTML = quotaText(quota);
            }
        });
    }

    /* ---------------- 结果渲染 ---------------- */

    function levelClass(level) {
        var text = String(level || '');
        if (/上上|大吉|上吉|吉|正位/.test(text)) return 'luck-good';
        if (/下下|下|凶|逆位/.test(text)) return 'luck-bad';
        return '';
    }

    function renderLines(hexagram) {
        if (!hexagram || !Array.isArray(hexagram.line_view) || hexagram.line_view.length === 0) return '';

        var rows = hexagram.line_view.map(function (item, index) {
            var bars = item.yang
                ? '<div class="dd-bar"></div>'
                : '<div class="dd-bar-split"><div class="dd-bar"></div><div class="dd-bar"></div></div>';
            var cls = 'dd-line-item' + (item.moving ? ' is-moving' : '');
            var note = item.moving ? '动' : item.label.replace('第', '');

            return '<div class="' + cls + '" style="opacity:0;transform:translateY(6px);transition:opacity .35s ease, transform .35s ease" data-delay="' + (index * 90) + '">' +
                '<div class="dd-line-note">' + escapeHtml(note) + '</div>' +
                '<div class="dd-line-mark">' + bars + '</div>' +
                '<div class="dd-line-note">' + escapeHtml(item.label) + '</div>' +
                '</div>';
        }).join('');

        var caption = '本卦' + (hexagram.upper ? ' · ' + hexagram.upper + '上' + hexagram.lower + '下' : '');
        var changed = hexagram.changed_title && hexagram.changed_title !== '—'
            ? '变卦：' + hexagram.changed_title
            : '';
        var mutual = hexagram.mutual_title && hexagram.mutual_title !== '—'
            ? '互卦：' + hexagram.mutual_title
            : '';

        return '<div class="dd-hexagram">' +
            '<div class="dd-hexagram-label">' + escapeHtml(caption) + '</div>' +
            '<div class="dd-lines">' + rows + '</div>' +
            (changed || mutual || hexagram.relation
                ? '<div class="dd-hexagram-label" style="margin-top:14px">' +
                    escapeHtml([changed, mutual, hexagram.relation ? hexagram.relation.text : ''].filter(Boolean).join(' · ')) +
                  '</div>'
                : '') +
            '</div>';
    }

    function revealLines(container) {
        if (!container) return;
        container.querySelectorAll('.dd-line-item').forEach(function (item) {
            var delay = parseInt(item.getAttribute('data-delay') || '0', 10);
            setTimeout(function () {
                item.style.opacity = '1';
                item.style.transform = 'none';
            }, delay);
        });
    }

    function renderThrows(extra) {
        if (!extra || !Array.isArray(extra.throws)) return '';
        var icons = { sheng: '圣', xiao: '笑', yin: '阴' };

        return '<div class="dd-block"><h3>掷杯结果</h3><div class="dd-throws">' +
            extra.throws.map(function (item, index) {
                return '<div class="dd-throw" style="--i:' + index + '">' +
                    '<div class="dd-throw-icon">' + escapeHtml(icons[item.key] || '') + '</div>' +
                    '<div class="dd-throw-name">' + escapeHtml(item.name) + '</div>' +
                    '<div class="dd-throw-desc">' + escapeHtml(item.desc) + '</div>' +
                    '</div>';
            }).join('') +
            '</div></div>';
    }

    function renderCards(extra) {
        if (!extra || !Array.isArray(extra.cards)) return '';
        return '<div class="dd-block"><h3>牌阵</h3><div class="dd-cards">' +
            extra.cards.map(function (card, index) {
                return '<div class="dd-card-item" style="--i:' + index + '">' +
                    '<div class="dd-card-pos">' + escapeHtml(card.position) + '</div>' +
                    '<div class="dd-card-name">' + escapeHtml(card.title) +
                    (card.reversed ? '<span class="dd-rev">逆位</span>' : '') +
                    '</div>' +
                    '<div class="dd-card-meaning">' + escapeHtml(card.meaning) + '</div>' +
                    '</div>';
            }).join('') +
            '</div></div>';
    }

    function renderMeta(meta) {
        if (!meta || typeof meta !== 'object') return '';
        var keys = Object.keys(meta);
        if (keys.length === 0) return '';

        return '<div class="dd-block"><h3>课体</h3><div class="dd-meta">' +
            keys.map(function (key) {
                return '<div class="dd-meta-item"><span>' + escapeHtml(key) + '</span><strong>' +
                    escapeHtml(meta[key]) + '</strong></div>';
            }).join('') +
            '</div></div>';
    }

    function renderResult(payload) {
        var result = payload.result || {};
        var extra = result.extra || {};

        var contentLabel = result.method_key === 'tarot'
            ? '牌义'
            : (result.method_key === 'qian' ? '签诗' : '卦辞');

        var html = '<div class="dd-result-head">' +
            '<div class="dd-result-method">' + escapeHtml(result.method_name || '') + '</div>' +
            '<h2 class="dd-result-title">' + escapeHtml(result.title || '') + '</h2>' +
            '<div class="dd-result-sub">' + escapeHtml(result.subtitle || '') +
            (result.level ? '<span class="dd-badge ' + levelClass(result.level) + '">' + escapeHtml(result.level) + '</span>' : '') +
            '</div></div>';

        html += renderLines(result.hexagram);
        html += renderThrows(extra);
        html += renderCards(extra);

        if (result.content) {
            html += '<div class="dd-block"><h3>' + contentLabel + '</h3><div class="dd-quote">' +
                escapeHtml(result.content) + '</div></div>';
        }

        if (result.detail) {
            html += '<div class="dd-block"><h3>解签</h3><div class="dd-detail">' +
                escapeHtml(result.detail) + '</div></div>';
        }

        html += renderMeta(result.meta);

        if (payload.is_free === false && payload.point_cost > 0) {
            html += '<div class="dd-quota-line">本次续签消耗 <strong>' + payload.point_cost + '</strong> 积分</div>';
        }
        if (payload.replayed) {
            html += '<div class="dd-quota-line">今日签已定，为你回放今日签文</div>';
        }

        var box = document.getElementById('dd-result');
        if (!box) return;
        box.innerHTML = html;
        box.classList.add('is-on');
        revealLines(box);

        // 避开 sticky 顶栏滚动定位
        var header = document.querySelector('.dd-topbar');
        var offset = (header ? header.offsetHeight : 0) + 8;
        var top = box.getBoundingClientRect().top + window.pageYOffset - offset;
        window.scrollTo({ top: top > 0 ? top : 0, behavior: 'smooth' });
    }

    /* ---------------- 起课仪式动画 ---------------- */

    var RITUAL_TEXT = {
        zhouyi: '正在摇卦…',
        number: '正在起数…',
        qian: '签筒摇动中…',
        liuren: '正在数宫…',
        meihua: '正在起卦…',
        liuyao: '正在掷钱…',
        beijiao: '正在掷杯…',
        tarot: '正在洗牌…'
    };

    var RITUAL_MIN = 1100;
    var reduceMotion = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    var ritualAt = 0;

    function ritualYao(i, yin) {
        return '<span class="dd-yao' + (yin ? ' is-yin' : '') + '" style="--i:' + i + '"></span>';
    }

    function ritualMarkup(key) {
        switch (key) {
            case 'zhouyi': {
                var gu = '';
                for (var g = 0; g < 4; g++) {
                    gu += '<b class="dd-gu" style="--g:' + g + ';--i:' + g + '"></b>';
                }
                return '<div class="dd-ritual dd-ritual-yao">' +
                    '<div class="dd-bagua">' + gu + '</div>' +
                    '<div class="dd-yao-set">' +
                    ritualYao(0, true) + ritualYao(1, false) + ritualYao(2, false) +
                    ritualYao(3, true) + ritualYao(4, false) + ritualYao(5, true) +
                    '</div></div>';
            }

            case 'number':
                return '<div class="dd-ritual dd-ritual-number">' +
                    '<div class="dd-nums">' +
                    '<span class="dd-num" style="--i:0">1</span>' +
                    '<span class="dd-num" style="--i:1">2</span>' +
                    '<span class="dd-num" style="--i:2">3</span>' +
                    '</div>' +
                    '<div class="dd-casts">' +
                    '<i style="--j:0"></i><i style="--j:1"></i>' +
                    '</div>' +
                    '<span class="dd-seal">卦</span>' +
                    '</div>';

            case 'qian':
                return '<div class="dd-ritual dd-ritual-qian"><div class="dd-tube">' +
                    '<span class="dd-tube-glow"></span>' +
                    '<span class="dd-stick" style="--i:0"></span>' +
                    '<span class="dd-stick" style="--i:1"></span>' +
                    '<span class="dd-stick" style="--i:2"></span>' +
                    '<span class="dd-stick" style="--i:3"></span>' +
                    '<span class="dd-stick is-draw"></span>' +
                    '</div></div>';

            case 'liuren':
                return '<div class="dd-ritual dd-ritual-liuren"><div class="dd-palm">' +
                    '<span class="dd-gate">留连</span>' +
                    '<span class="dd-gate">空亡</span>' +
                    '<span class="dd-gate is-hit" style="--i:2"><b>小吉</b><i class="dd-finger"></i></span>' +
                    '<span class="dd-gate is-hit" style="--i:0"><b>大安</b><i class="dd-finger"></i></span>' +
                    '<span class="dd-gate is-hit" style="--i:1"><b>速喜</b><i class="dd-finger"></i></span>' +
                    '<span class="dd-gate">赤口</span>' +
                    '</div></div>';

            case 'meihua': {
                var petals = '';
                for (var p = 0; p < 5; p++) {
                    petals += '<i class="dd-petal" style="--p:' + p + '"></i>';
                }
                return '<div class="dd-ritual dd-ritual-meihua">' +
                    '<div class="dd-plum">' + petals + '<b class="dd-plum-core"></b></div>' +
                    '<div class="dd-mh-yao">' +
                    '<span class="dd-yao" style="--i:2"></span>' +
                    '<span class="dd-yao is-yin" style="--i:1"></span>' +
                    '<span class="dd-yao" style="--i:0"></span>' +
                    '</div>' +
                    '<div class="dd-tiyong"><i>体</i><i>用</i></div>' +
                    '</div>';
            }

            case 'liuyao':
                return '<div class="dd-ritual dd-ritual-liuyao">' +
                    '<div class="dd-shell">' +
                    '<span class="dd-coin" style="--i:0"></span>' +
                    '<span class="dd-coin" style="--i:1"></span>' +
                    '<span class="dd-coin" style="--i:2"></span>' +
                    '<em class="dd-spark" style="--s:0"></em>' +
                    '<em class="dd-spark" style="--s:1"></em>' +
                    '<em class="dd-spark" style="--s:2"></em>' +
                    '</div>' +
                    '<div class="dd-yao-mini">' +
                    ritualYao(0, false) + ritualYao(1, true) + ritualYao(2, false) +
                    ritualYao(3, false) + ritualYao(4, true) + ritualYao(5, false) +
                    '</div></div>';

            case 'beijiao':
                return '<div class="dd-ritual dd-ritual-beijiao">' +
                    '<span class="dd-ripple"></span>' +
                    '<span class="dd-ripple is-second"></span>' +
                    '<span class="dd-jiao" style="--i:0"></span>' +
                    '<span class="dd-jiao is-second" style="--i:1"></span>' +
                    '</div>';

            case 'tarot':
                return '<div class="dd-ritual dd-ritual-tarot">' +
                    '<span class="dd-card-back" style="--i:0"><i class="dd-sheen"></i></span>' +
                    '<span class="dd-card-back" style="--i:1"><i class="dd-sheen"></i></span>' +
                    '<span class="dd-card-back" style="--i:2"><i class="dd-sheen"></i></span>' +
                    '</div>';

            default:
                return '<div class="dd-ritual dd-ritual-yao">' + ritualYao(0, false) + '</div>';
        }
    }

    function ritualStart() {
        var slot = document.getElementById('dd-ritual-slot');
        var text = document.getElementById('dd-ritual-text');
        ritualAt = Date.now();
        if (text) {
            text.textContent = RITUAL_TEXT[DD.methodKey] || '正在起课…';
        }
        if (!slot) return;
        slot.innerHTML = reduceMotion ? '' : ritualMarkup(DD.methodKey);
    }

    function ritualWait() {
        if (reduceMotion) return Promise.resolve();
        var left = RITUAL_MIN - (Date.now() - ritualAt);
        return new Promise(function (resolve) {
            setTimeout(resolve, Math.max(0, left));
        });
    }

    /* ---------------- 表单 ---------------- */

    function collectForm(form) {
        var payload = { method_key: DD.methodKey };
        var numbers = [];

        form.querySelectorAll('input,select').forEach(function (field) {
            if (!field.name || field.disabled) return;
            if (field.type === 'radio' && !field.checked) return;

            var name = field.name;
            if (name.slice(-2) === '[]') {
                if (field.value !== '' && field.value !== null) {
                    numbers.push(parseInt(field.value, 10));
                }
                return;
            }
            if (field.value === '') return;

            payload[name] = field.type === 'number' ? parseInt(field.value, 10) : field.value;
        });

        if (numbers.length > 0) {
            payload.numbers = numbers.filter(function (n) {
                return !isNaN(n) && n > 0;
            });
        }

        return payload;
    }

    function setBusy(busy, form) {
        var button = form.querySelector('[data-dd-submit]');
        var loading = document.getElementById('dd-loading');
        var result = document.getElementById('dd-result');
        if (button) {
            button.disabled = busy;
            button.textContent = busy ? '起课中…' : (button.getAttribute('data-label') || '起 课');
        }
        if (loading) {
            loading.classList.toggle('is-on', busy);
        }
        if (busy) {
            ritualStart();
        } else {
            var slot = document.getElementById('dd-ritual-slot');
            if (slot) slot.innerHTML = '';
        }
        if (busy && result) {
            result.classList.remove('is-on');
        }
    }

    function submitDraw(form) {
        var payload = collectForm(form);

        var quotaLine = document.querySelector('[data-dd-quota]:not([data-dd-method])');
        if (quotaLine && quotaLine.getAttribute('data-can-draw') === '0') {
            if (DD.needLogin) {
                toast('免费次数已用完，登录后可续签', 'error');
                setTimeout(function () { window.location.href = DD.loginUrl; }, 1200);
            } else {
                toast('免费次数已用完，本次将消耗积分续签', 'error');
            }
        }

        setBusy(true, form);

        Promise.all([
            request('/draw', { method: 'POST', body: payload }),
            ritualWait()
        ]).then(function (out) {
            var res = out[0];
            setBusy(false, form);
            if (res.code !== 0) {
                toast(res.message || '起课失败', 'error');
                return;
            }
            renderResult(res.data);
            applyQuota(res.data.quota);
            var quotaNode = document.querySelector('[data-dd-quota]:not([data-dd-method])');
            if (quotaNode && res.data.quota) {
                quotaNode.setAttribute('data-can-draw', res.data.quota.can_draw ? '1' : '0');
            }
            if (res.data.replayed) {
                toast('今日签已定，回放今日签文');
            }
        }).catch(function () {
            setBusy(false, form);
            toast('网络异常，请稍后重试', 'error');
        });
    }

    /**
     * 切换输入区域显隐，并同步内部字段的 disabled（隐藏区不提交）
     */
    function switchArea(nodes, hide) {
        nodes.forEach(function (area) {
            area.classList.toggle('is-hidden', hide);
            area.querySelectorAll('input,select').forEach(function (field) {
                field.disabled = hide;
            });
        });
    }

    function bindForm() {
        var form = document.getElementById('dd-form');
        if (!form) return;

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            submitDraw(form);
        });

        // 玩法内的二选一（起卦方式 / 掷数 / 牌阵）
        form.querySelectorAll('.dd-segment').forEach(function (group) {
            group.querySelectorAll('button').forEach(function (button) {
                button.addEventListener('click', function () {
                    group.querySelectorAll('button').forEach(function (b) {
                        b.classList.remove('is-active');
                    });
                    button.classList.add('is-active');

                    // 同步隐藏字段（掷数 / 牌阵）
                    var setName = button.getAttribute('data-set');
                    if (setName) {
                        var hiddenInput = form.querySelector('[name="' + setName + '"]');
                        if (hiddenInput) {
                            hiddenInput.value = button.getAttribute('data-value') || '';
                        }
                    }

                    var target = button.getAttribute('data-show');
                    var hide = button.getAttribute('data-hide');
                    if (target) {
                        switchArea(document.querySelectorAll('.' + target), false);
                    }
                    if (hide) {
                        switchArea(document.querySelectorAll('.' + hide), true);
                    }
                });
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        bindForm();

        // 额度节流刷新：页面停留较久时同步今日额度
        var quotaNode = document.querySelector('[data-dd-quota]:not([data-dd-method])');
        if (quotaNode && DD.methodKey) {
            request('/quota/' + encodeURIComponent(DD.methodKey)).then(function (res) {
                if (res.code === 0 && res.data && res.data.quota) {
                    applyQuota(res.data.quota);
                    quotaNode.setAttribute('data-can-draw', res.data.quota.can_draw ? '1' : '0');
                }
            }).catch(function () {});
        }
    });

    window.DD.toast = toast;
    window.DD.request = request;
    window.DD.renderResult = renderResult;
})();
