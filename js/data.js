const TaibahRewards = {
    getState() {
      try {
        return JSON.parse(localStorage.getItem('taibah_rewards_state') || '{}');
      } catch {
        return {};
      }
    },
    saveState(state) {
      localStorage.setItem('taibah_rewards_state', JSON.stringify(state));
    },
    grantReward(rewardId, title = 'مكافأة زيارة معالم طيبة') {
      const state = this.getState();
      state[rewardId] = {
        title,
        unlockedAt: new Date().toISOString(),
        used: false,
        usedAt: null
      };
      this.saveState(state);
      window.dispatchEvent(new CustomEvent('taibah:reward-updated'));
    },
    markRewardUsed(rewardId) {
      const state = this.getState();
      if (!state[rewardId]) return;
      state[rewardId].used = true;
      state[rewardId].usedAt = new Date().toISOString();
      this.saveState(state);
      window.dispatchEvent(new CustomEvent('taibah:reward-updated'));
    },
    hasUnusedReward() {
      const state = this.getState();
      return Object.values(state).some((item) => item && item.used === false);
    }
  };