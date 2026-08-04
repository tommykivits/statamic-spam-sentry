<script setup>
import {
  Card,
  Panel,
  Table,
  TableCell,
  TableRow,
} from '@statamic/cms/ui';

defineProps({
  entries: {
    type: Array,
    required: true,
  },
});
</script>

<template>
  <div
      class="mx-auto max-w-5xl 3xl:max-w-6xl"
      data-max-width-wrapper
  >
    <ui-header title="Spam Sentry Log" />

    <Panel heading="Recently Blocked Submissions">
      <Card class="py-0!">
        <EmptyState
            v-if="entries.length === 0"
            icon="shield-check"
            heading="No spam detected"
            description="Blocked submissions will appear here."
        />

        <Table
            v-else
            class="w-full"
        >
          <TableRow>
            <TableCell class="w-48 font-bold">
              Date & Time
            </TableCell>

            <TableCell class="w-32 font-bold">
              Type
            </TableCell>

            <TableCell class="font-bold">
              Message
            </TableCell>

            <TableCell class="w-40 font-bold">
              IP-adres
            </TableCell>

            <TableCell class="w-64 font-bold">
              Path
            </TableCell>
          </TableRow>

          <TableRow
              v-for="(entry, index) in entries"
              :key="`${entry.occurred_at}-${entry.type}-${index}`"
          >
            <TableCell class="whitespace-nowrap text-sm">
              {{ entry.occurred_at }}
            </TableCell>

            <TableCell class="whitespace-nowrap">
              <ui-badge>
                {{ entry.type }}
              </ui-badge>
            </TableCell>

            <TableCell>
              {{ entry.message }}
            </TableCell>

            <TableCell class="whitespace-nowrap font-mono text-xs">
              {{ entry.ip ?? '—' }}
            </TableCell>

            <TableCell class="break-all text-sm text-gray-600">
              {{ entry.path ?? '—' }}
            </TableCell>
          </TableRow>
        </Table>
      </Card>
    </Panel>
  </div>
</template>