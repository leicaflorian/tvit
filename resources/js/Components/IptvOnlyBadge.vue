<template>
  <span class="iptv-only-badge" :title="title" :aria-label="title">
    <i class="mdi mdi-lock" aria-hidden="true"></i>
    <span v-if="!iconOnly">Solo IPTV</span>
  </span>
</template>

<script setup lang="ts">
defineProps({
  // the guide's channel column has room only for the icon
  iconOnly: Boolean
})

const title = 'Flusso non sicuro (http): nel sito il browser può bloccarlo, usalo da un\'app IPTV'
</script>

<style scoped lang="scss">
// same look as GeoBadge, so the two badges sit well together
.iptv-only-badge {
  display: inline-flex;
  align-items: center;
  gap: .2rem;
  flex-shrink: 0;
  padding: .05rem .4rem;
  border: 1px solid rgba(255, 255, 255, .25);
  border-radius: 999px;
  font-size: .62rem;
  font-weight: 600;
  line-height: 1.4;
  letter-spacing: .02em;
  color: rgba(255, 255, 255, .75);
  white-space: nowrap;

  .mdi {
    font-size: .75rem;
    line-height: 1;
  }
}
</style>
