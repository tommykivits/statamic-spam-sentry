import SpamLog from './components/SpamLog.vue';

Statamic.booting(() => {
    Statamic.$inertia.register('spam-sentry::SpamLog', SpamLog);
});