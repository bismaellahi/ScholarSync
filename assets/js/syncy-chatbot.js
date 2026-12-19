(function(){
  const launcher=document.getElementById('syncyLauncher');
  const panel=document.getElementById('syncyPanel');
  const close=document.getElementById('syncyClose');
  const messages=document.getElementById('syncyMessages');
  const form=document.getElementById('syncyForm');
  const input=document.getElementById('syncyInput');
  if(!launcher||!panel||!messages||!form||!input)return;

  function toggle(open){
    panel.hidden=!open;
    launcher.setAttribute('aria-expanded',String(open));
    if(open) input.focus();
  }
  launcher.addEventListener('click',()=>toggle(panel.hidden));
  close.addEventListener('click',()=>toggle(false));

  function addMessage(text,kind){
    const div=document.createElement('div');
    div.className='syncy-message '+(kind==='user'?'syncy-user-message':'syncy-bot-message');
    div.textContent=text;
    messages.appendChild(div);
    messages.scrollTop=messages.scrollHeight;
  }
  function replyFor(q){
    const s=q.toLowerCase();
    if(/assignment|deadline|task/.test(s)) return 'Open Assignments from your dashboard. You can add a task, set its deadline and priority, then update its status as you make progress. 📚';
    if(/material|resource|book|pdf/.test(s)) return 'Open Study Materials to browse learning resources. Use the subject or search options to find the material you need. ✨';
    if(/note/.test(s)) return 'Go to Study Notes to create, view and search your notes. Keep each topic in a separate note so it is easier to revise. 📝';
    if(/scholarship|internship|opportunit/.test(s)) return 'Visit Scholarships & Internships to explore opportunities. Add interesting ones to your application tracker so you can follow their deadlines. 🎓';
    if(/schedule|planner|study plan|timetable/.test(s)) return 'Open your Study Schedule and add study sessions or events. Try short focused sessions with a clear subject and time. ⏰';
    if(/nsct|data structure|prompt|problem solv/.test(s)) return 'For NSCT preparation, start with Data Structures, Prompt Writing and Problem Solving. Practise a little every day and revise your weak topics. 💜';
    if(/hello|hi|hey/.test(s)) return 'Hiii! 💜 What are we working on today?';
    return 'I can help with ScholarSync sections like Assignments, Study Materials, Notes, Scholarships, Internships, Schedule and NSCT preparation. Tell me which one you need help with!';
  }
  function send(text){
    const q=(text||'').trim();
    if(!q)return;
    addMessage(q,'user');
    input.value='';
    window.setTimeout(()=>addMessage(replyFor(q),'bot'),350);
  }
  form.addEventListener('submit',e=>{e.preventDefault();send(input.value);});
  document.querySelectorAll('[data-syncy]').forEach(btn=>btn.addEventListener('click',()=>send(btn.getAttribute('data-syncy'))));
})();