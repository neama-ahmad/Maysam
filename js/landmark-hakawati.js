(() => {
    const hakawatiBtn = document.getElementById('hakawatiBtn');
    const stopBtn = document.getElementById('hakawatiStopBtn');
    const panel = document.getElementById('hakawatiPanel');
    const statusEl = document.getElementById('hakawatiStatus');
    const scriptEl = document.getElementById('hakawatiScript');
  
    if (!hakawatiBtn || !('speechSynthesis' in window)) return;
  
    function getCurrentLandmark() {
      const params = new URLSearchParams(window.location.search);
      const idParam = params.get('id');
      const slugParam = params.get('slug');
  
      if (typeof TAIBAH_LANDMARKS !== 'undefined' && Array.isArray(TAIBAH_LANDMARKS)) {
        const found = TAIBAH_LANDMARKS.find(
          (item) => String(item.id) === String(idParam) || item.slug === slugParam
        );
        if (found) return found;
      }
  
      const titleEl = document.querySelector('[data-landmark-name], #landmarkTitle, h1, h2');
      const descEl = document.querySelector('[data-landmark-desc], #landmarkDesc, .landmark-description');
  
      return {
        name_ar: titleEl ? titleEl.textContent.trim() : 'معلم من معالم المدينة المنورة',
        category: 'معالم المدينة المنورة',
        description_ar: descEl
          ? descEl.textContent.trim()
          : 'معلم عريق يحمل في طياته سيرة المكان وأثره التاريخي في طيبة الطيبة.'
      };
    }
  
    function buildHijaziStory(landmark) {
      const name = landmark.name_ar;
      const desc = landmark.description_ar;
      const cat = landmark.category ? ` ضمن ${landmark.category}` : '';
  
      return (
        `يا مرحبا ألف ومية مرحبا بك في طيبة الطيبة، نور الله ديارها. ` +
        `أنا حكواتي، وبحكيك اليوم قصة ${name}${cat}. ` +
        `${desc} ` +
        `المكان ده في المدينة له هيبة وسكينة تحسها من أول خطوة، والناس هنا يحفظون تاريخه ويفرحون بزواره. ` +
        `خليك متأمل في تفاصيله وعيش اللحظة، والله يكتب لك زيارة مباركة وختم يبقى ذكرى حلوة في جواز طيبة.`
      );
    }
  
    function pickSaudiMaleVoice() {
      const voices = window.speechSynthesis.getVoices() || [];
      const arabicVoices = voices.filter((v) => v.lang && v.lang.toLowerCase().startsWith('ar'));
  
      const maleHints = ['male', 'man', 'hamed', 'naayf', 'tariq', 'majed', 'salman', 'fahad', 'ziad', 'ali'];
      const isLikelyMale = (voice) => {
        const n = (voice.name || '').toLowerCase();
        return maleHints.some((hint) => n.includes(hint));
      };
  
      return (
        arabicVoices.find((v) => v.lang.toLowerCase().includes('ar-sa') && isLikelyMale(v)) ||
        arabicVoices.find((v) => isLikelyMale(v)) ||
        arabicVoices.find((v) => v.lang.toLowerCase().includes('ar-sa')) ||
        arabicVoices[0] ||
        null
      );
    }
  
    function stopNarration() {
      window.speechSynthesis.cancel();
      hakawatiBtn.classList.remove('is-speaking');
      stopBtn.hidden = true;
      statusEl.textContent = 'متوقف';
    }
  
    function startNarration() {
      window.speechSynthesis.cancel();
  
      const landmark = getCurrentLandmark();
      const storyText = buildHijaziStory(landmark);
  
      panel.hidden = false;
      scriptEl.textContent = storyText;
      statusEl.textContent = 'جاري السرد بالصوت...';
  
      const utterance = new SpeechSynthesisUtterance(storyText);
      utterance.lang = 'ar-SA';
      utterance.rate = 0.95;
      utterance.pitch = 0.85;
  
      const chosenVoice = pickSaudiMaleVoice();
      if (chosenVoice) {
        utterance.voice = chosenVoice;
      }
  
      utterance.onstart = () => {
        hakawatiBtn.classList.add('is-speaking');
        stopBtn.hidden = false;
        statusEl.textContent = 'يتحدث الآن...';
      };
  
      utterance.onend = () => {
        hakawatiBtn.classList.remove('is-speaking');
        stopBtn.hidden = true;
        statusEl.textContent = 'اكتمل السرد';
      };
  
      utterance.onerror = () => {
        hakawatiBtn.classList.remove('is-speaking');
        stopBtn.hidden = true;
        statusEl.textContent = 'تعذر تشغيل الصوت على هذا الجهاز';
      };
  
      window.speechSynthesis.speak(utterance);
    }
  
    window.speechSynthesis.onvoiceschanged = () => {
      pickSaudiMaleVoice();
    };
  
    hakawatiBtn.addEventListener('click', startNarration);
    stopBtn.addEventListener('click', stopNarration);
    window.addEventListener('beforeunload', stopNarration);
  })();