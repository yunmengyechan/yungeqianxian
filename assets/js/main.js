/**
 * 云阁前线 · 前端交互脚本
 * 功能：移动端菜单、用户信息下拉、表单验证提示、提示条自动消失、留言字数统计
 */
(function () {
  'use strict';

  // ---------- 页面进入动画 ----------
  // 仅本会话首次进入时播放，站内跳转不再重复显示
  (function () {
    var loader = document.getElementById('pageLoader');
    if (!loader) { return; }
    if (sessionStorage.getItem('site_entered')) {
      loader.remove();
      return;
    }
    sessionStorage.setItem('site_entered', '1');
    // 动画最短展示时间后淡出
    setTimeout(function () {
      loader.classList.add('hide');
      setTimeout(function () { loader.remove(); }, 550);
    }, 1400);
  })();

  // ---------- 移动端导航开关 ----------
  var navToggle = document.getElementById('navToggle');
  var mainNav = document.getElementById('mainNav');
  if (navToggle && mainNav) {
    navToggle.addEventListener('click', function () {
      var open = mainNav.classList.toggle('open');
      navToggle.classList.toggle('open', open);
      navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    // 点击导航链接后自动收起菜单
    mainNav.addEventListener('click', function (e) {
      if (e.target.closest('a')) {
        mainNav.classList.remove('open');
        navToggle.classList.remove('open');
        navToggle.setAttribute('aria-expanded', 'false');
      }
    });
  }

  // ---------- 用户信息下拉菜单 ----------
  var userBtn = document.getElementById('userMenuBtn');
  var dropdown = document.getElementById('userDropdown');
  if (userBtn && dropdown) {
    userBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      var show = dropdown.classList.toggle('show');
      userBtn.setAttribute('aria-expanded', show ? 'true' : 'false');
    });
    // 点击页面其他位置关闭下拉
    document.addEventListener('click', function (e) {
      if (!e.target.closest('.user-menu')) {
        dropdown.classList.remove('show');
        userBtn.setAttribute('aria-expanded', 'false');
      }
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        dropdown.classList.remove('show');
        userBtn.setAttribute('aria-expanded', 'false');
      }
    });
  }

  // ---------- 表单客户端验证提示 ----------
  // 页面中带 data-validate 属性的表单才会启用
  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    var rules = {
      username: function (v) { return v.trim().length >= 2 ? '' : '用户名至少 2 个字符'; },
      password: function (v, f) {
        if (v.length < 6) { return '密码至少 6 位'; }
        if (f.username && v === f.username.value.trim()) { return '密码不能与用户名相同'; }
        if (/^\d+$/.test(v)) { return '密码不能是纯数字'; }
        return '';
      },
      password_confirm: function (v, f) { return v === f.password.value ? '' : '两次输入的密码不一致'; },
      email: function (v) { return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.trim()) ? '' : '邮箱格式不正确'; },
      game_id: function (v) { return v.trim() !== '' ? '' : '请输入游戏 ID'; },
      content: function (v) { return v.trim() !== '' ? '' : '留言内容不能为空'; }
    };

    function setHint(input) {
      var hint = form.querySelector('[data-hint="' + input.name + '"]');
      var check = rules[input.name];
      var msg = check ? check(input.value, form) : '';
      if (hint) { hint.textContent = msg; }
      input.classList.toggle('invalid', !!msg);
      input.classList.toggle('valid', !msg && input.value.trim() !== '');
      return msg;
    }

    form.querySelectorAll('input, textarea').forEach(function (input) {
      if (!rules[input.name]) { return; }
      input.addEventListener('input', function () { setHint(input); });
      input.addEventListener('blur', function () { setHint(input); });
    });

    // 提交前统一校验，有错误则阻止提交并聚焦第一个错误项
    form.addEventListener('submit', function (e) {
      var firstBad = null;
      form.querySelectorAll('input, textarea').forEach(function (input) {
        if (!rules[input.name]) { return; }
        var msg = setHint(input);
        if (msg && !firstBad) { firstBad = input; }
      });
      if (firstBad) {
        e.preventDefault();
        firstBad.focus();
      }
    });
  });

  // ---------- 提示条自动消失 ----------
  document.querySelectorAll('.alert').forEach(function (alert) {
    setTimeout(function () {
      alert.classList.add('hide');
      setTimeout(function () { alert.remove(); }, 700);
    }, 4000);
  });

  // ---------- 留言字数统计 ----------
  var contentInput = document.getElementById('messageContent');
  var counter = document.getElementById('charCount');
  if (contentInput && counter) {
    var max = 500;
    contentInput.addEventListener('input', function () {
      var len = contentInput.value.length;
      counter.textContent = len + ' / ' + max;
      counter.style.color = len > max ? 'var(--danger)' : '';
    });
  }
  // ---------- 随机邀请码生成 ----------
  document.querySelectorAll('[data-generate-code]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.getAttribute('data-generate-code'));
      if (!input) { return; }
      var chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
      var code = '';
      for (var i = 0; i < 8; i++) {
        code += chars.charAt(Math.floor(Math.random() * chars.length));
      }
      input.value = code;
      input.classList.remove('invalid');
      input.classList.add('valid');
    });
  });

  // ---------- 邀请码点击复制 ----------
  document.querySelectorAll('[data-copy]').forEach(function (el) {
    el.addEventListener('click', function () {
      var text = el.getAttribute('data-copy');
      var origin = el.textContent;

      function feedback(ok) {
        el.textContent = ok ? '已复制 ✓' : '复制失败';
        setTimeout(function () { el.textContent = origin; }, 1200);
      }

      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(
          function () { feedback(true); },
          function () { feedback(false); }
        );
      } else {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try { feedback(document.execCommand('copy')); } catch (err) { feedback(false); }
        document.body.removeChild(ta);
      }
    });
  });
})();