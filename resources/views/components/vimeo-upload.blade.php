<div class="h-full!">

    <!-- FilePond 輸入框 -->
    <input type="file" class="filepond" id="video-pond"
               name="filepond" accept="video/mp4">
    @push('scripts')
        <script>

            // 註冊 FilePond 插件
            FilePond.registerPlugin(FilePondPluginMediaPreview);
            FilePond.registerPlugin(FilePondPluginFileValidateType);

            document.addEventListener("livewire:navigated", () => {
              initUpload();
            });

            function initUpload() {
              // 通知管理：允許多個通知向下排列
              const notificationContainer = document.createElement('div');
              notificationContainer.id = 'notification-container';
              notificationContainer.className = 'fixed top-4 right-4 z-50 flex flex-col gap-2';
              document.body.appendChild(notificationContainer);

              const showNotification = (message, type = 'success') => {
                console.log('顯示通知:', message, type); // 調試日志
                const container = document.getElementById('notification-container');
                if (!container) {
                  console.error('通知容器未找到，創建新容器');
                  const newContainer = document.createElement('div');
                  newContainer.id = 'notification-container';
                  newContainer.className = 'fixed top-4 right-4 z-50 flex flex-col gap-2';
                  document.body.appendChild(newContainer);
                }

                const notification = document.createElement('div');
                notification.className = `notification p-4 rounded-lg shadow-lg text-white ${type === 'success' ? 'bg-emerald-500' : 'bg-red-500'}`;
                notification.textContent = message;

                // 添加滑入動畫
                notification.style.opacity = '0';
                notification.style.transform = 'translateY(10px)';
                notificationContainer.appendChild(notification);

                requestAnimationFrame(() => {
                  notification.style.opacity = '1';
                  notification.style.transform = 'translateY(0)';
                });

                // 自動消失（3 秒後）
                setTimeout(() => {
                  notification.style.opacity = '0';
                  notification.style.transform = 'translateY(10px)';
                  setTimeout(() => notification.remove(), 500); // 淡出後移除
                }, 3000);

                // 添加動畫
                notification.style.transition = 'opacity 0.5s ease-in-out, transform 0.5s ease-in-out';
              };

              // 初始化 FilePond
              const inputElement = document.querySelector('#video-pond');

              // Filament 表單欄位
              const videoTitle = document.getElementById("data.title");
              const videoDescription = document.getElementById("data.description");
              const videoFolder = document.getElementById("currentFolder");

              // 初始化 FilePond 並配置多檔案上傳
              const pond = FilePond.create(inputElement, {
                allowVideoPreview: false,
                allowMultiple: true, // 允許多檔案上傳
                allowRemove: true,
                acceptedFileTypes: ['video/*'],
                storeAsFile: false, // 關閉 storeAsFile，讓 FilePond 處理上傳
                maxParallelUploads: 5, // 限制並行上傳數量，平衡效能與伺服器負載
                maxFiles: 100,
                checkValidity: true,
                server: {
                  process: (fieldName, file, metadata, load, error, progress, abort) => {
                    // 獲取 Vimeo 上傳連結並上傳
                    const formData = new FormData();
                    const fileName = file.name.replace(/\.[^/.]+$/, "");
                    const title = videoTitle?.value.trim() || fileName; // 使用表單值或檔案名稱
                    const description = videoDescription?.value.trim() || "這是一段自動生成的影片描述";
                    const folder = videoFolder?.value.trim() || null;
                    formData.append("size", file.size);
                    formData.append("type", file.type);
                    formData.append("name", title);
                    formData.append("description", description);
                    if (folder) {
                      formData.append("folder", folder);
                    }
                    fetch("{{ route('platform.courses.upload-link') }}", {
                      method: "POST",
                      headers: {
                        "X-CSRF-TOKEN": "{{ csrf_token() }}"
                      },
                      body: formData
                    })
                      .then(response => response.json())
                      .then(data => {
                        if (!data.upload_link && data.error) {
                          console.log(data.error);
                          error(data.error);
                          showNotification(data.error, 'error');
                          pond.removeFiles()
                          return;
                        }

                        const uploadLink = data.upload_link;

                        // 使用 tus-js-client 上傳到 Vimeo
                        const upload = new tus.Upload(file, {
                          endpoint: uploadLink,
                          uploadUrl: uploadLink,
                          retryDelays: [0, 1000, 3000, 5000],
                          metadata: {
                            filename: file.name,
                            filetype: file.type,
                          },
                          onError: (err) => {
                            error(err.message);
                            abort(); // 中止上傳
                            showNotification(`檔案 ${file.name} 上傳失敗：${err.message}`, 'error');
                          },
                          onProgress: (bytesUploaded, bytesTotal) => {
                            progress(true, bytesUploaded, bytesTotal); // 更新 FilePond 進度
                          },
                          onSuccess: () => {
                            load(uploadLink); // 上傳成功後返回 Vimeo 影片 URL
                            showNotification(`檔案 ${file.name} 上傳成功！`, 'success');
                          },
                        });

                        upload.start();
                      })
                      .catch(err => {
                        error("獲取上傳連結失敗：" + err);
                        showNotification("獲取上傳連結失敗：" + err, 'error');
                      });

                    // 返回中止函數
                    return {
                      abort: () => {
                        upload.abort();
                        showNotification("上傳失敗：" , 'error');
                        abort();
                      }
                    };
                  },
                  revert: null, // 禁用撤銷（可根據需求實現）
                  load: null,   // 禁用加載（除非需要恢復已上傳檔案）
                },
                onprocessfiles: function() {
                  pond.removeFiles();
                  Livewire.dispatch('reset-media', { media_id: null })
                },
                labelIdle: '拖放影片或點擊選擇上傳影片',
                labelFileLoading: '加載中...',
                labelFileProcessing: '上傳中...',
                labelFileProcessingComplete: '上傳完成',
                labelButtonRetryItemProcessing: '重新上傳',
                labelFileProcessingAborted: '取消上傳',
                labelTapToCancel: '點擊取消',
                fileValidateTypeLabelExpectedTypes: '只能上傳mp4類型的影片檔案！',
                credits: false,
              });
              pond.on('warning', (error, file, status) => {
                switch (error.code) {
                  case 0:
                    showNotification('檔案數量過多，請重新選擇！', 'error');
                    break;
                }

              });
            }

        </script>
    @endpush
</div>