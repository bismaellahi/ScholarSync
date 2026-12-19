
(() => {
  if (document.querySelector('.ss-chat-launcher')) return;

  const launcher = document.createElement('button');
  launcher.className = 'ss-chat-launcher';
  launcher.type = 'button';
  launcher.setAttribute('aria-label', 'Open Syncy study assistant');
  launcher.innerHTML = '<span class="ss-launcher-face">🤖</span><span class="ss-launcher-label">Ask Syncy 💜</span>';

  const panel = document.createElement('section');
  panel.className = 'ss-chat-panel';
  panel.setAttribute('aria-label', 'Syncy study assistant');
  panel.hidden = true;

  panel.innerHTML = `
    <div class="ss-chat-head">
      <div class="ss-bot-avatar">🤖</div>
      <div class="ss-chat-heading">
        <strong>Syncy 💜</strong>
        <span><i></i> Your dancing study buddy</span>
      </div>
      <button class="ss-chat-close" type="button">×</button>
    </div>

    <div class="ss-chat-messages" aria-live="polite">
      <div class="ss-message ss-bot-message">
        <span class="ss-message-avatar">🤖</span>
        <div class="ss-bubble">Hiiii! I'm Syncy! 💜✨ Your cute little study buddy! I can help you with NSCT preparation, notes, assignments, scholarships and internships. Let's make studying fun! 🌸</div>
      </div>
    </div>

    <div class="ss-quick-questions">
      <button type="button" data-question="Help me prepare for NSCT">✨ NSCT Prep</button>
      <button type="button" data-question="How can I find scholarships?">🎓 Scholarships</button>
      <button type="button" data-question="How can I apply for internships?">💼 Internships</button>
      <button type="button" data-question="Help me with my study notes">📚 Study Notes</button>
    </div>

    <form class="ss-chat-form">
      <input class="ss-chat-input" type="text" placeholder="Ask your buddy anything..." autocomplete="off" maxlength="300">
      <button class="ss-chat-send" type="submit">➤</button>
    </form>
    <div class="ss-chat-foot">Made with love for ScholarSync ♡</div>
  `;

  document.body.append(launcher, panel);

  const messages = panel.querySelector('.ss-chat-messages');
  const input = panel.querySelector('.ss-chat-input');

  function addMessage(text, type) {
    const row = document.createElement('div');
    row.className = `ss-message ${type === 'user' ? 'ss-user-message' : 'ss-bot-message'}`;

    if (type !== 'user') {
      const avatar = document.createElement('span');
      avatar.className = 'ss-message-avatar';
      avatar.textContent = '🤖';
      row.appendChild(avatar);
    }

    const bubble = document.createElement('div');
    bubble.className = 'ss-bubble';
    bubble.textContent = text;
    row.appendChild(bubble);

    messages.appendChild(row);
    messages.scrollTop = messages.scrollHeight;
  }

  function answer(question) {
    const q = question.toLowerCase();

    if (/hello|hi\b|hey|salam|assalam/.test(q))
      return 'Hiiii! 💜 So happy to see you! What shall we study today? 🌸';

    if (/scholarship/.test(q))
      return '🎓 SCHOLARSHIP GUIDE 💜\n\n1. Search scholarships offered by universities and official government portals.\n2. Check eligibility, CGPA and deadline.\n3. Prepare your transcripts, CNIC/B-form and certificates.\n4. Write a strong personal statement.\n5. Submit before the deadline.\n6. Save the application link and track your status.\n\nTip: Never pay an unknown person who promises a guaranteed scholarship!';

    if (/internship/.test(q))
      return '💼 INTERNSHIP GUIDE 💜\n\n1. Prepare an updated CV.\n2. Make a LinkedIn profile.\n3. Search company career pages and trusted internship portals.\n4. Check required skills and eligibility.\n5. Apply with your CV and a short cover letter.\n6. Prepare for interviews.\n\nKeep a record of the company, application date and response! 🌷';

    if (/cv|resume/.test(q))
      return '📄 CV TIPS 💜\n\nInclude your name and contact details, education, skills, projects, certificates and experience. Keep it clear, professional and preferably 1 page if you are a student.';

    if (/nsct|test prep|preparation|data structure|prompt writ|problem solv|logical reason|programming fundamental/.test(q))
      return '✨ NSCT PREPARATION 💜\n\nYour preparation topics:\n\n1. Data Structures: Arrays, Linked Lists, Stacks, Queues and Trees.\n2. Prompt Writing: Clear instructions and effective prompts.\n3. Problem Solving: Break problems into smaller steps.\n4. Logical & Analytical Reasoning.\n5. Programming Fundamentals.\n\nPractice a little every day! 🌸';

    if (/note|lecture|pdf|study material/.test(q))
      return '📚 Open Study Notes from the left menu. Select your subject and find the notes available there. Happy studying! 💜';

    if (/assignment|homework|task|due date/.test(q))
      return '📝 Open Assignments from the left menu to view your tasks and deadlines. If an assignment is missing, ask your teacher to publish it.';

    if (/schedule|timetable|event|class/.test(q))
      return '🗓️ Open My Schedule from the left menu to check your study sessions and upcoming events. Try adding a small daily study target!';

    if (/teacher|upload|post|create/.test(q))
      return '👩‍🏫 Teachers can use Teacher Tools to upload notes, publish opportunities, manage schedules and create assignments.';

    if (/thank|thanks|shukriya/.test(q))
      return 'Awww! You are most welcome! 💜 Keep shining and keep learning! ✨';

    return 'Hiii! 💜 I can guide you with scholarships, internships, CV preparation, NSCT, study notes, assignments and schedules. Ask me anything about these topics! 🌸';
  }

  function send(text) {
    const clean = text.trim();
    if (!clean) return;
    addMessage(clean, 'user');
    addMessage(answer(clean), 'bot');
  }

  launcher.addEventListener('click', () => {
    panel.hidden = !panel.hidden;
    launcher.classList.toggle('ss-launcher-open', !panel.hidden);
    if (!panel.hidden) input.focus();
  });

  panel.querySelector('.ss-chat-close').addEventListener('click', () => {
    panel.hidden = true;
    launcher.classList.remove('ss-launcher-open');
  });

  panel.querySelector('.ss-chat-form').addEventListener('submit', event => {
    event.preventDefault();
    send(input.value);
    input.value = '';
    input.focus();
  });

  panel.querySelectorAll('[data-question]').forEach(button => {
    button.addEventListener('click', () => send(button.dataset.question));
  });
})();
