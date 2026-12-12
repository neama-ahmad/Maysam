const myRewardsBtn = document.getElementById('myRewardsBtn');
const useRewardBtn = document.getElementById('useRewardBtn');

function syncRewardAlert() {
  if (!myRewardsBtn) return;
  const activeAlert = TaibahRewards.hasUnusedReward();
  myRewardsBtn.classList.toggle('has-unclaimed-reward', activeAlert);
  myRewardsBtn.setAttribute('aria-live', activeAlert ? 'polite' : 'off');
}

// عند حصول المستخدم على مكافأة (مثال بعد إتمام ختم أو شرط مكافأة):
// TaibahRewards.grantReward('landmark-explorer-1', 'خصم تجربة ضيافة طيبة');

// عند استخدام المكافأة فعلياً فقط يتوقف الوميض:
if (useRewardBtn) {
  useRewardBtn.addEventListener('click', () => {
    const state = TaibahRewards.getState();
    const pendingKey = Object.keys(state).find((k) => state[k] && !state[k].used);
    if (pendingKey) {
      TaibahRewards.markRewardUsed(pendingKey);
    }
  });
}

window.addEventListener('taibah:reward-updated', syncRewardAlert);
window.addEventListener('storage', syncRewardAlert);
syncRewardAlert();