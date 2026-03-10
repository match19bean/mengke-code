<script setup>
import { router } from '@inertiajs/vue3';

// 更新閱讀資料
router.post(route('epub-reader.reading.set'), {
  ebookable_id: '01JHPE098PEYKPDPNECRF4QKJH',
  pages_read: 10,
  bookmarks: '{"2":{"page_title":"","page":"2","created_at":"2024-08-26 09:53:57","notes":"123"}}',
  highlights:
    '{"7":[{"content":"aaa","notes":"bbb","page":"7","created_at":"2024-12-08 23:30:44"}]}',
});

// 取得閱讀資料
router.get(route('epub-reader.reading.get'), {
  ebookable_id: '01JHPE098PEYKPDPNECRF4QKJH',
});
</script>
<template>
  <div></div>
</template>
