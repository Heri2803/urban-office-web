@extends('layouts.app')

@section('head')
{{-- Midtrans Snap JS --}}
@if(config('midtrans.is_production'))
    {{-- PRODUCTION --}}
    <script type="text/javascript"
            src="https://app.midtrans.com/snap/snap.js"
            data-client-key="{{ config('midtrans.client_key') }}">
    </script>
    <script>console.log('✅ Midtrans PRODUCTION mode aktif');</script>
@else
    {{-- SANDBOX (fallback) --}}
    <script type="text/javascript"
            src="https://app.sandbox.midtrans.com/snap/snap.js"
            data-client-key="{{ config('midtrans.client_key') }}">
    </script>
    <script>console.warn('⚠️ Midtrans SANDBOX mode aktif (development only)');</script>
@endif

<script>
function previewFileName(input) {
    const file = input.files[0];
    if (file) {
        document.getElementById('fileNamePreview').textContent = "File dipilih: " + file.name;
    }
}

function openSnap(token)
{
    document.body.style.overflow = 'hidden';
    if (typeof snap === 'undefined') {
        document.body.style.overflow = '';
        alert('Midtrans Snap SDK belum siap. Silakan coba refresh halaman.');
        return;
    }
    snap.pay(token,
    {
        onSuccess: function(result) {
            console.log("Success:", result);
            document.body.style.overflow = '';
            location.reload();
        },
        onPending: function(result) {
            console.log("Pending:", result);
            document.body.style.overflow = '';
        },
        onError: function(result) {
            console.error("Error:", result);
            document.body.style.overflow = '';
        },
        onClose: function() {
            document.body.style.overflow = '';
            alert('Anda menutup popup tanpa menyelesaikan pembayaran.');
        }
    });
}

document.addEventListener('alpine:init', () => {
    Alpine.store('documentModal', {
        isOpen: false,
        transactionId: null,
        open(transactionId) {
            this.transactionId = transactionId;
            this.isOpen = true;
        },
        close() {
            this.isOpen = false;
            this.transactionId = null;
        }
    });

    Alpine.data('mailsData', () => ({
        isFilterOpen: false,
        allTransactions: @json($transactions), 
        filterStatus: '', 
        filterDate: '',
        currentPage: 1,
        itemsPerPage: 5,
        attachmentPreview: null,
        documentStatus: {},

        // ============ CHAT WIDGET STATE ============
        isChatOpen: false,  // ✅ Diganti dari 'isOpen'
        chatMessages: [],
        newChatMessage: '',
        isSendingChatMessage: false,
        isLoadingChatMessages: false,

        // 🆕 Separate stores for UI state
        messagesStore: {}, // { transactionId: [messages] }
        uiState: {}, // { transactionId: { showMessages, isLoadingMessages, isSending, etc } }
        
        isLoading: false,
        pollingInterval: null,
        csrfToken: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content'),
        userId: {{ auth()->id() ?? 0 }},

        get activeTransactions() {
            return this.filteredTransactions.map(t => ({
                ...t,
                unreadCount: this.calculateUnreadCount(this.messagesStore[t.id] || [])
            }));
        },

        get totalUnreadCount() {
            return this.activeTransactions.reduce((sum, t) => sum + (t.unreadCount || 0), 0);
        },

        openChat() {
            this.isChatOpen = true;
            console.log('💬 Chat opened - Simple mode');

            // Langsung load messages dari transaction pertama yang ada
            this.$nextTick(() => {
                // Jika ada transactions, load messages dari yang pertama
                if (this.allTransactions && this.allTransactions.length > 0) {
                    const firstTransactionId = this.allTransactions[0].id;
                    console.log('📨 Auto-using transaction:', firstTransactionId);
                    this.loadChatMessages(firstTransactionId);
                } else {
                    console.log('⚠️ No transactions available');
                    this.chatMessages = [];
                }

                // Auto-focus input
                const input = this.$refs.chatInput;
                if (input) input.focus();
            });
        },

        async loadAllChatMessages() {
            try {
                this.isLoadingChatMessages = true;
                console.log('📨 Loading all chat messages...');

                // Jika ada transaksi, ambil messages dari transaksi pertama
                if (this.allTransactions && this.allTransactions.length > 0) {
                    const firstTransaction = this.allTransactions[0];
                    const transactionId = firstTransaction.id;

                    console.log('📨 Using transaction:', transactionId);
                    await this.loadChatMessages(transactionId);
                } else {
                    console.log('⚠️ No transactions available');
                    this.chatMessages = [];
                }

            } catch (error) {
                console.error('❌ Error loading all messages:', error);
                this.showNotification('error', 'Gagal memuat pesan: ' + error.message);
            } finally {
                this.isLoadingChatMessages = false;
            }
        },

        onLocationSelected() {
            console.log('📍 Location selected:', this.selectedLocationId);

            if (!this.selectedLocationId) {
                this.selectedLocation = null;
                this.selectedChatTransactionId = null;
                this.selectedChatTransaction = null;
                this.chatMessages = [];
                return;
            }

            // Cari location yang dipilih
            this.selectedLocation = this.locationsWithTransactions.find(
                loc => loc.id == this.selectedLocationId
            );

            console.log('📍 Found location:', this.selectedLocation);

            if (!this.selectedLocation || !this.selectedLocation.transactions) {
                console.log('❌ No transactions found for this location');
                this.chatMessages = [];
                return;
            }

            // Debug: Tampilkan transactions yang tersedia
            console.log('📍 Transactions available:', this.selectedLocation.transactions);

            // Jika hanya ada 1 transaction, auto-select
            if (this.selectedLocation.transactions.length === 1) {
                const transaction = this.selectedLocation.transactions[0];
                console.log('📍 Auto-selecting transaction:', transaction.id);

                this.selectedChatTransactionId = transaction.id;
                this.selectedChatTransaction = this.findTransaction(transaction.id);

                // ✅ PASTIKAN MEMANGGIL loadChatMessages() BUKAN loadMessages()
                this.loadChatMessages(transaction.id);
            } else if (this.selectedLocation.transactions.length > 1) {
                // Reset transaction selection jika >1 transaction
                console.log('📍 Multiple transactions, waiting for user selection');
                this.selectedChatTransactionId = null;
                this.selectedChatTransaction = null;
                this.chatMessages = [];
            } else {
                console.log('📍 No transactions in this location');
                this.chatMessages = [];
            }
        },

        closeChat() {
            this.isChatOpen = false;
            this.chatMessages = [];
            this.newChatMessage = '';
            this.attachmentPreview = null;
        },

        handleAttachmentChange(event) {
            console.log('=== 📎 START handleAttachmentChange DEBUG ===');
            console.log('📎 Event received:', event);

            if (!event) {
                console.error('❌ Event is undefined!');
                console.trace('Trace where this was called from:');
                return;
            }

            console.log('📎 Event type:', event.type);
            console.log('📎 Event target:', event.target);
            console.log('📎 Event target tagName:', event.target?.tagName);
            console.log('📎 Event target type:', event.target?.type);

            const input = event.target;
            if (!input) {
                console.error('❌ No input element found in event');
                return;
            }

            console.log('📎 Input files:', input.files);
            console.log('📎 Input files length:', input.files?.length);

            if (!input.files || !input.files[0]) {
                console.log('ℹ️ No file selected or files array empty');
                return;
            }

            const file = input.files[0];
            console.log('📎 File selected:', {
                name: file.name,
                size: file.size,
                type: file.type,
                lastModified: new Date(file.lastModified).toLocaleString(),
                isFile: file instanceof File,
                isBlob: file instanceof Blob
            });

            // Validasi size
            const maxSize = 5 * 1024 * 1024; // 5MB
            console.log('📎 Size check:', {
                fileSize: file.size,
                maxSize: maxSize,
                isValid: file.size <= maxSize
            });

            if (file.size > maxSize) {
                console.error('❌ File too large:', file.size, '>', maxSize);
                this.showNotification('error', 'Ukuran file maksimal 5MB');
                input.value = '';
                return;
            }

            // Validasi type
            const allowedTypes = [
                'image/jpeg', 'image/png', 'image/gif',
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.ms-excel',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'text/plain'
            ];

            console.log('📎 Type check:', {
                fileType: file.type,
                isAllowed: allowedTypes.includes(file.type),
                allowedTypes: allowedTypes
            });

            if (!allowedTypes.includes(file.type)) {
                console.error('❌ File type not allowed:', file.type);
                this.showNotification('error', 'Tipe file tidak didukung.');
                input.value = '';
                return;
            }

            // Set preview
            this.attachmentPreview = {
                name: file.name,
                size: file.size,
                type: file.type,
                file: file,
                timestamp: new Date().toISOString()
            };

            console.log('✅ Attachment preview set:', this.attachmentPreview);
            console.log('✅ Alpine reactivity check - attachmentPreview should be reactive');

            input.value = '';
            console.log('✅ Input cleared');
            console.log('=== 🏁 END handleAttachmentChange DEBUG ===\n\n');
        },

        getUIState(transactionId) {
            // Initialize uiState jika belum ada
            if (!this.uiState) {
                this.uiState = {};
            }

            // Create state untuk transaction jika belum ada
            if (!this.uiState[transactionId]) {
                this.uiState[transactionId] = {
                    showMessages: false,
                    isLoadingMessages: false,
                    newMessage: '',
                    attachmentPreview: null,
                    isSending: false
                };
            }

            return this.uiState[transactionId];
        },

        quickAction(transactionId, actionType) {
            const messages = {
                'status': 'Bisa tolong cek status pembayaran untuk transaksi ini?',
                'payment': 'Saya ada pertanyaan tentang metode pembayaran yang tersedia',
                'other': 'Saya butuh bantuan terkait transaksi ini'
            };

            const uiState = this.getUIState(transactionId);
            uiState.newMessage = messages[actionType] || 'Saya butuh bantuan terkait transaksi ini';

            // Auto-focus ke textarea
            this.$nextTick(() => {
                const textarea = document.querySelector(`[x-ref="messageInput"]`);
                if (textarea) textarea.focus();
            });

            console.log(`Quick action: ${actionType} for transaction ${transactionId}`);
        },

        get filteredTransactions() {
            return this.allTransactions.filter(transaction => {
                const statusMatch = this.filterStatus === '' || transaction.status === this.filterStatus;
                let dateMatch = true;

                if (this.filterDate) {
                    const bookingDate = transaction.booking_date
                        ? new Date(transaction.booking_date).toISOString().split('T')[0]
                        : '';
                    dateMatch = bookingDate === this.filterDate;
                }

                return statusMatch && dateMatch;
            });
        },

        get paginatedTransactions() {
            const start = (this.currentPage - 1) * this.itemsPerPage;
            const end = start + this.itemsPerPage;
            return this.filteredTransactions.slice(start, end);
        },

        get totalPages() {
            return Math.ceil(this.filteredTransactions.length / this.itemsPerPage);
        },

        get pageNumbers() {
            const total = this.totalPages;
            const current = this.currentPage;
            const pages = [];

            if (total <= 7) {
                // Tampilkan semua halaman jika total sedikit
                return Array.from({ length: total }, (_, i) => i + 1);
            }
        
            // Selalu tampilkan halaman pertama
            pages.push(1);

            if (current <= 4) {
                // Dekat awal: 1, 2, 3, 4, 5, ..., total
                pages.push(2, 3, 4, 5, '...', total);
            } else if (current >= total - 3) {
                // Dekat akhir: 1, ..., total-4, total-3, total-2, total-1, total
                pages.push('...', total - 4, total - 3, total - 2, total - 1, total);
            } else {
                // Tengah: 1, ..., current-1, current, current+1, ..., total
                pages.push('...', current - 1, current, current + 1, '...', total);
            }
        
            return pages;
        },

        goToPage(page) {
            if (page >= 1 && page <= this.totalPages) {
                this.currentPage = page;
                this.scrollToTop();
            }
        },

        nextPage() {
            if (this.currentPage < this.totalPages) {
                this.currentPage++;
                this.scrollToTop();
            }
        },

        prevPage() {
            if (this.currentPage > 1) {
                this.currentPage--;
                this.scrollToTop();
            }
        },

        scrollToTop() {
            const wrapper = document.getElementById('mail-content-wrapper');
            if (wrapper) {
                wrapper.scrollIntoView({ 
                    behavior: 'smooth', 
                    block: 'start' 
                });
            }
        },

        resetFilter() {
            this.filterStatus = '';
            this.filterDate = '';
            this.currentPage = 1;
        },

        toggleMessages(transactionId) {
            const uiState = this.getUIState(transactionId);
            uiState.showMessages = !uiState.showMessages;
            
            console.log('🔘 Toggle messages:', { 
                transactionId, 
                showMessages: uiState.showMessages,
                hasMessages: !!this.messagesStore[transactionId]
            });
            
            // Load messages if showing and not loaded yet
            if (uiState.showMessages && !this.messagesStore[transactionId]) {
                this.loadMessages(transactionId);
            }
        },

        // Find transaction helpers (keep for compatibility)
        findPaginatedTransaction(transactionId) {
            return this.paginatedTransactions.find(t => t.id == transactionId);
        },

        findTransaction(transactionId) {
            // Cari di allTransactions
            const transaction = this.allTransactions.find(t => t.id == transactionId);
            if (transaction) return transaction;

            // Jika tidak ada, coba cari di locations data
            for (const location of this.locationsWithTransactions) {
                if (location.transactions) {
                    const found = location.transactions.find(t => t.id == transactionId);
                    if (found) return found;
                }
            }

            return null;
        },


        // 🔧 FIXED: Load messages
        async loadMessages(transactionId) {
            const uiState = this.getUIState(transactionId);
            if (uiState.isLoadingMessages) return;

            try {
                uiState.isLoadingMessages = true;
                
                const url = `/dashboard/mails/transaction/${transactionId}/messages`;
                console.log('📨 Fetching from URL:', url);
                
                const response = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                console.log('📨 Response status:', response.status);
                
                const responseText = await response.text();
                console.log('📨 Response text (first 500 chars):', responseText.substring(0, 500));
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }

                const data = JSON.parse(responseText);
                console.log('📨 Parsed data:', data);
                
                if (data.success) {
                    console.log('📨 Messages count:', data.messages?.length || 0);
                    this.updateTransactionMessages(transactionId, data.messages || []);
                } else {
                    throw new Error(data.error || 'Failed to load messages');
                }
                
            } catch (error) {
                console.error('❌ Error loading messages:', error);
                this.showNotification('error', 'Gagal memuat pesan: ' + error.message);
            } finally {
                uiState.isLoadingMessages = false;
            }
        },

        async loadChatMessages(transactionId) {
            if (!transactionId) {
                console.log('❌ No transaction ID provided');
                return;
            }

            try {
                this.isLoadingChatMessages = true;
                console.log('📨 Loading chat messages for transaction:', transactionId);

                const url = `/dashboard/mails/transaction/${transactionId}/messages`;
                console.log('📨 Fetching from URL:', url);

                const response = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                console.log('📨 Response status:', response.status);

                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }

                const data = await response.json();
                console.log('📨 Parsed data:', data);

                if (data.success) {
                    // ✅ SIMPAN KE chatMessages (untuk chat widget)
                    this.chatMessages = data.messages || [];
                    console.log('✅ Chat messages loaded:', this.chatMessages.length);

                    // ✅ JUGA update ke messagesStore (untuk consistency)
                    this.updateTransactionMessages(transactionId, data.messages || []);

                    // Auto-scroll ke bawah
                    this.$nextTick(() => {
                        this.scrollToMessageBottom();
                    });
                } else {
                    throw new Error(data.error || 'Failed to load messages');
                }

            } catch (error) {
                console.error('❌ Error loading chat messages:', error);
                this.showNotification('error', 'Gagal memuat pesan: ' + error.message);
            } finally {
                this.isLoadingChatMessages = false;
            }
        },

        async sendChatMessage() {
            console.log('=== 🚀 START sendChatMessage DEBUG ===');

            // Validasi
            if (!this.newChatMessage.trim() && !this.attachmentPreview?.file) {
                console.log('❌ Message and attachment are empty');
                this.showNotification('warning', 'Silakan ketik pesan atau lampirkan file');
                return;
            }

            console.log('📝 Message content:', this.newChatMessage);

            // Cari transaction ID untuk kirim message
            if (!this.allTransactions || this.allTransactions.length === 0) {
                console.log('❌ No transactions available');
                this.showNotification('error', 'Tidak ada transaksi untuk mengirim pesan');
                return;
            }

            // Gunakan transaction pertama
            const transactionId = this.allTransactions[0].id;
            console.log('🎯 Using transaction for chat:', transactionId);

            // DEBUG ATTACHMENT
            console.log('📎 === ATTACHMENT DEBUG ===');
            console.log('📎 attachmentPreview exists:', !!this.attachmentPreview);

            try {
                this.isSendingChatMessage = true;
                console.log('🔄 Starting send process...');

                const formData = new FormData();

                // Hanya append message jika ada isinya
                if (this.newChatMessage.trim()) {
                    formData.append('message', this.newChatMessage.trim());
                }

                formData.append('transaction_id', transactionId);

                // Handle attachment
                if (this.attachmentPreview?.file) {
                    console.log('📎 Adding attachment:', this.attachmentPreview.name);
                    formData.append('attachment', this.attachmentPreview.file);
                }

                // Route yang sudah ada
                const url = `/dashboard/mails/transaction/${transactionId}/message`;
                console.log('🌐 Sending to URL:', url);

                const startTime = Date.now();
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Accept': 'application/json'
                    },
                    body: formData
                });

                console.log(`⏱️ Request took: ${Date.now() - startTime}ms`);
                console.log('📥 Response status:', response.status);

                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }

                const data = await response.json();
                console.log('📥 Parsed response data:', data);

                if (data.success && data.message) {
                    console.log('🎉 Message sent successfully!');

                    // 🟢 DEBUG DETAIL: Lihat struktur attachment
                    console.log('🔍 ATTACHMENT STRUCTURE:', {
                        attachment: data.message.attachment,
                        type: typeof data.message.attachment,
                        includes_serve: data.message.attachment?.includes('message-attachments'),
                        split: data.message.attachment?.split('/'),
                        last_part: data.message.attachment?.split('/').pop()
                    });

                    // 🟢 FIX: Buat URL attachment yang benar
                    let attachmentUrl = null;

                    if (data.message.attachment) {
                        // Kasus 1: Sudah full URL dari server
                        if (data.message.attachment.startsWith('http')) {
                            attachmentUrl = data.message.attachment;
                        }
                        // Kasus 2: Sudah mengandung "message-attachments/"
                        else if (data.message.attachment.includes('message-attachments/')) {
                            // Extract filename setelah "message-attachments/"
                            const filename = data.message.attachment.replace('message-attachments/', '');
                            attachmentUrl = `/message-attachments/${filename}`;
                        }
                        // Kasus 3: Hanya filename
                        else {
                            attachmentUrl = `/message-attachments/${data.message.attachment.split('/').pop()}`;
                        }
                    }

                    console.log('🔍 Generated attachment URL:', attachmentUrl);

                    // 🟢 FIX: Buat message object dengan URL yang benar
                    const newMessage = {
                        id: data.message.id,
                        sender_id: data.message.sender_id,
                        receiver_id: data.message.receiver_id,
                        message: data.message.message || '',
                        attachment: data.message.attachment,
                        attachment_name: data.message.attachment_name,
                        attachment_size: data.message.attachment_size,
                        attachment_mime: data.message.attachment_mime,
                        // 🟢 GUNAKAN URL YANG SUDAH DIPERBAIKI
                        attachment_url: data.message.attachment_url || attachmentUrl,
                        is_read: data.message.is_read || false,
                        read_at: data.message.read_at,
                        created_at: data.message.created_at,
                        updated_at: data.message.updated_at,
                        sender: data.message.sender || {
                            id: data.message.sender_id,
                            name: 'Anda',
                            email: null,
                            role: 'user'
                        },
                        receiver: data.message.receiver,
                        is_me: true,
                        // Tambahkan timestamp untuk reactivity
                        _ts: Date.now()
                    };

                    console.log('📨 New message object:', newMessage);
                    console.log('📎 Final Attachment URL:', newMessage.attachment_url);

                    // 🟢 Tambahkan ke array dengan PUSH
                    this.chatMessages.push(newMessage);

                    // 🟢 Force reactivity dengan BUAT ARRAY BARU
                    this.chatMessages = [...this.chatMessages];

                    console.log('📊 Chat messages count:', this.chatMessages.length);

                    // Clear form
                    this.newChatMessage = '';
                    this.attachmentPreview = null;

                    console.log('✅ UI cleared');
                    this.showNotification('success', 'Pesan berhasil dikirim');

                    // 🟢 Double nextTick untuk memastikan DOM update
                    await this.$nextTick();
                    await this.$nextTick();

                    // Scroll ke bawah
                    this.scrollToChatBottom();

                    // 🟢 OPTIONAL: Extra force untuk gambar (cache bust)
                    if (newMessage.attachment_url) {
                        setTimeout(() => {
                            const index = this.chatMessages.length - 1;
                            if (this.chatMessages[index]) {
                                // Tambahkan timestamp untuk cache busting
                                const updatedMessage = {
                                    ...this.chatMessages[index],
                                    attachment_url: newMessage.attachment_url + '?t=' + Date.now()
                                };

                                // Update dengan cara yang reactive
                                this.chatMessages[index] = updatedMessage;
                                this.chatMessages = [...this.chatMessages];
                            }
                        }, 100);
                    }

                } else {
                    throw new Error(data.message || 'Failed to send message');
                }

            } catch (error) {
                console.error('❌ Error sending chat message:', error);
                this.showNotification('error', 'Gagal mengirim pesan: ' + error.message);
            } finally {
                this.isSendingChatMessage = false;
                console.log('=== 🏁 END sendChatMessage DEBUG ===\n\n');
            }
        },

        scrollToChatBottom() {
            console.log('⬇️ Scroll to bottom called');
            this.$nextTick(() => {
                const container = this.$refs.chatBody;
                if (container) {
                    container.scrollTop = container.scrollHeight;
                    console.log('✅ Scrolled to bottom');
                } else {
                    console.warn('⚠️ chatBody container not found');
                }
            });
        },

        // Method untuk load locations dengan transactions
        async loadLocationsWithTransactions() {
            try {
                console.log('🔄 Loading locations with transactions...');

                // ✅ PASTIKAN URL BENAR
                const url = '/dashboard/mails/locations-with-transactions';
                console.log('📡 Fetching from:', url);

                const response = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                console.log('📡 Response status:', response.status);

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }

                const data = await response.json();
                console.log('📡 Locations data:', data);

                if (data.success) {
                    this.locationsWithTransactions = data.locations || [];
                    console.log('✅ Locations loaded:', this.locationsWithTransactions.length);
                } else {
                    throw new Error(data.message || 'Failed to load locations');
                }

            } catch (error) {
                console.error('❌ Error loading locations:', error);
                this.showNotification('error', 'Gagal memuat data lokasi: ' + error.message);
            }
        },

        // Ganti activeTransactions dengan locations untuk dropdown
        get locationsForChat() {
            if (!this.locationsWithTransactions || this.locationsWithTransactions.length === 0) {
                return [];
            }

            return this.locationsWithTransactions.map(location => ({
                ...location,
                unreadCount: this.calculateUnreadCountForLocation(location.id)
            }));
        },

        // Hitung unread count per location
        calculateUnreadCountForLocation(locationId) {
            const location = this.locationsWithTransactions.find(loc => loc.id == locationId);
            if (!location || !location.transactions) return 0;

            let totalUnread = 0;

            location.transactions.forEach(transaction => {
                const messages = this.messagesStore[transaction.id] || [];
                totalUnread += this.calculateUnreadCount(messages);
            });

            return totalUnread;
        },

        // 🔧 FIXED: Send message
        async sendMessage(transactionId) {
            const uiState = this.getUIState(transactionId);
            
            console.log('🚀 sendMessage called:', {
                transactionId,
                message: uiState.newMessage,
                hasAttachment: !!uiState.attachmentPreview
            });
            
            if (!uiState.newMessage?.trim()) {
                console.warn('⚠️ Message is empty');
                return;
            }

            try {
                uiState.isSending = true;
                
                const formData = new FormData();
                formData.append('message', uiState.newMessage.trim());
                formData.append('transaction_id', transactionId); // ✅ Tambahkan ini untuk controller
                
                if (uiState.attachmentPreview?.file) {
                    formData.append('attachment', uiState.attachmentPreview.file);
                }

                // ✅ FIX: Gunakan URL sesuai route Anda
                const url = `/dashboard/mails/transaction/${transactionId}/message`;
                console.log('📤 Sending to:', url);
                console.log('📤 FormData:', {
                    message: uiState.newMessage.trim(),
                    transaction_id: transactionId,
                    hasAttachment: !!uiState.attachmentPreview
                });

                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });

                console.log('📥 Response status:', response.status);

                const responseText = await response.text();
                console.log('📥 Response text (first 500):', responseText.substring(0, 500));

                const data = JSON.parse(responseText);
                console.log('📥 Parsed response:', data);

                if (!response.ok) {
                    throw new Error(data.message || `HTTP error! status: ${response.status}`);
                }

                if (data.success && data.message) {
                    this.addMessageToTransaction(transactionId, data.message);
                    console.log('✅ Message added to store');
                    
                    // Clear form
                    uiState.newMessage = '';
                    uiState.attachmentPreview = null;
                    
                    this.showNotification('success', 'Pesan berhasil dikirim');
                    
                    this.$nextTick(() => {
                        this.scrollToMessageBottom(transactionId);
                    });
                } else {
                    throw new Error(data.message || 'Failed to send message');
                }
                
            } catch (error) {
                console.error('❌ Error sending message:', error);
                console.error('❌ Error stack:', error.stack);
                this.showNotification('error', error.message || 'Gagal mengirim pesan');
            } finally {
                uiState.isSending = false;
            }
        },

        // 🔧 FIXED: Remove attachment
        removeAttachment(transactionId) {
            const uiState = this.getUIState(transactionId);
            uiState.attachmentPreview = null;
        },

        async loadDocumentStatus(transactionId) {
            try {
                const response = await fetch(
                    `/dashboard/mails/documents/status/${transactionId}`,
                    {
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    }
                );

                if (!response.ok) return;

                const data = await response.json();

                if (data.success) {
                    this.documentStatus = {
                        ...this.documentStatus,
                        [transactionId]: data.documents
                    };
                }
            } catch (error) {
                console.error('❌ Error loading document status:', error);
            }
        },

        getDocumentStatus(transactionId, type) {
            return this.documentStatus[transactionId]?.[type]?.status || 'missing';
        },

        getDocumentLabel(type) {
            const labels = {
                ktp: 'KTP',
                npwp: 'NPWP',
                akta_perusahaan: 'Akta',
                siup_nib: 'SIUP/NIB'
            };
            return labels[type] || type;
        },

        getUploadedCount(transactionId) {
            const docs = this.documentStatus[transactionId] || {};
            return Object.values(docs).filter(d => d.exists).length;
        },


        // Mark all as read
        async markAllAsRead(transactionId) {
            try {
                // ✅ FIX: Gunakan URL sesuai route
                const url = `/dashboard/mails/transaction/${transactionId}/mark-read`;
                console.log('📖 Marking as read:', url);
                
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (response.ok) {
                    const data = await response.json();
                    if (data.success) {
                        this.updateTransactionUnreadCount(transactionId, 0);
                        console.log('✅ Messages marked as read');
                        this.showNotification('success', 'Pesan ditandai sudah dibaca');
                    }
                } else {
                    console.error('❌ Failed to mark as read:', response.status);
                }
            } catch (error) {
                console.error('❌ Error marking messages as read:', error);
            }
        },

        // 🔧 FIXED: Update messages
        updateTransactionMessages(transactionId, messages) {
            console.log('🔄 updateTransactionMessages called:', {
                transactionId,
                messagesCount: messages.length,
                sampleMessage: messages[0] // Debug first message
            });
            
            // Store messages dengan format yang benar
            this.messagesStore[transactionId] = messages.map(msg => ({
                id: msg.id,
                message: msg.message,
                sender_id: msg.sender_id,
                sender: msg.sender ? {
                    id: msg.sender.id,
                    name: msg.sender.name,
                    email: msg.sender.email
                } : null,
                receiver_id: msg.receiver_id,
                is_read: msg.is_read,
                created_at: msg.created_at,
                attachment_name: msg.attachment_name,
                attachment_url: msg.attachment_url,
                attachment_mime: msg.attachment_mime,
                attachment_size: msg.attachment_size
            }));
            
            console.log('✅ Updated messagesStore for transaction:', transactionId);
        },

        // 🔧 FIXED: Add single message
        addMessageToTransaction(transactionId, message) {
            if (!this.messagesStore[transactionId]) {
                this.messagesStore[transactionId] = [];
            }
            this.messagesStore[transactionId].push(message);
            
            console.log('✅ Message added to store:', {
                transactionId,
                totalMessages: this.messagesStore[transactionId].length
            });
        },

        // Update unread count
        updateTransactionUnreadCount(transactionId, count) {
            const messages = this.messagesStore[transactionId];
            if (messages) {
                messages.forEach(msg => {
                    if (msg.receiver_id == {{ auth()->id() ?? 0 }}) {
                        msg.is_read = true;
                    }
                });
            }
        },

        // Calculate unread count
        calculateUnreadCount(messages) {
            if (!messages || !Array.isArray(messages)) return 0;
            const userId = {{ auth()->id() ?? 0 }};
            return messages.filter(msg => 
                msg.receiver_id == userId && !msg.is_read
            ).length;
        },

        // Format time
        formatMessageTime(timestamp) {
            if (!timestamp) return '';
            
            try {
                const date = new Date(timestamp);
                const now = new Date();
                const diffMs = now - date;
                const diffMins = Math.floor(diffMs / 60000);
                const diffHours = Math.floor(diffMs / 3600000);
                const diffDays = Math.floor(diffMs / 86400000);

                if (diffMins < 1) return 'Baru saja';
                if (diffMins < 60) return `${diffMins}m yang lalu`;
                if (diffHours < 24) return `${diffHours}j yang lalu`;
                if (diffDays < 7) return `${diffDays}h yang lalu`;
                
                return date.toLocaleDateString('id-ID', {
                    day: '2-digit',
                    month: 'short',
                    year: date.getFullYear() !== now.getFullYear() ? 'numeric' : undefined
                });
            } catch (e) {
                return '';
            }
        },

        // Format file size
        formatFileSize(bytes) {
            if (!bytes) return '0 B';
            
            const units = ['B', 'KB', 'MB', 'GB'];
            let size = bytes;
            let unitIndex = 0;

            while (size >= 1024 && unitIndex < units.length - 1) {
                size /= 1024;
                unitIndex++;
            }

            return `${size.toFixed(1)} ${units[unitIndex]}`;
        },

        // Scroll to bottom
        scrollToMessageBottom(transactionId) {
            this.$nextTick(() => {
                const container = document.querySelector(`[data-transaction="${transactionId}"]`);
                if (container) {
                    container.scrollTop = container.scrollHeight;
                }
            });
        },

        // Show notification
        showNotification(type, message) {
            const notification = document.createElement('div');
            notification.className = `fixed top-4 right-4 z-50 px-4 py-3 rounded-lg shadow-lg transform transition-all duration-300 ${
                type === 'success' ? 'bg-green-500 text-white' :
                type === 'error' ? 'bg-red-500 text-white' :
                type === 'warning' ? 'bg-yellow-500 text-white' :
                'bg-blue-500 text-white'
            }`;
            notification.innerHTML = `
                <div class="flex items-center">
                    <span class="mr-2">${type === 'success' ? '✓' : type === 'error' ? '✗' : '!'}</span>
                    <span>${message}</span>
                </div>
            `;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.classList.add('opacity-0', 'translate-x-full');
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        },

        init() {
            const mainContent = document.getElementById('mail-content-wrapper');
            if (mainContent) {
                mainContent.classList.remove('opacity-0', 'translate-y-6');
                mainContent.classList.add('opacity-100', 'translate-y-0');
            }

            this.$watch('filterStatus', () => { this.currentPage = 1; });
            this.$watch('filterDate', () => { this.currentPage = 1; });

            // Load dokumen status untuk Virtual Office
            this.allTransactions
                .filter(t => t.room_type === 'Virtual Office')
                .forEach(t => this.loadDocumentStatus(t.id));

            window.addEventListener('document-updated', (e) => {
                if (e.detail?.transactionId) {
                    this.loadDocumentStatus(e.detail.transactionId);
                }
            });
        }

    }));
});

</script>
@endsection

@section('content')
<div class="flex min-h-screen bg-gray-50">
    <div class="flex-1 ml-0 md:ml-60 lg:ml-64 xl:ml-64 flex flex-col mb-10">

        <div>
            @include('layouts.components.mailsbar')
        </div>

        <div x-data="mailsData" id="mail-content-wrapper" 
            class="flex-1 p-4 md:p-6 opacity-0 translate-y-6 transition-all duration-500 ease-out">
            
            {{-- Mail Header & Filter --}}
            <div class="mb-4 md:mb-6 flex justify-between items-center relative">
                <h2 class="text-lg md:text-xl font-semibold text-gray-800">
                    Kontak Pesan Masuk
                </h2>
                
                <div class="relative" @click.outside="isFilterOpen = false">
                    <button @click="isFilterOpen = !isFilterOpen" 
                            class="p-2 rounded-full text-gray-600 hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-orange-500 transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-1 1h-1a1 1 0 00-1 1v8a1 1 0 01-1 1H7a1 1 0 01-1-1v-8a1 1 0 00-1-1H4a1 1 0 01-1-1V4z"/>
                        </svg>
                    </button>

                    <div x-show="isFilterOpen" 
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 scale-95" 
                        x-transition:enter-end="opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100 scale-100"
                        x-transition:leave-end="opacity-0 scale-95"
                        class="absolute right-0 mt-2 w-64 origin-top-right bg-white rounded-md shadow-lg ring-1 ring-black ring-opacity-5 p-4 z-10">
                        
                        <div class="space-y-3">
                            <h4 class="text-sm font-semibold text-gray-700">Filter Transaksi</h4>
                            
                            <select x-model="filterStatus" class="form-select block w-full pl-3 pr-10 py-2 text-sm border-gray-300 focus:ring-orange-500 focus:border-orange-500 rounded-md shadow-sm">
                                <option value="">Semua Status</option>
                                <option value="settlement">Settlement (Lunas)</option>
                                <option value="pending">Pending (Menunggu)</option>
                                <option value="failure">Failure (Gagal)</option>
                                <option value="expire">Expire (Kadaluarsa)</option>
                                <option value="cancel">Cancel (Dibatalkan)</option>
                            </select>
                            
                            <input x-model="filterDate" type="date" placeholder="Filter Tanggal Booking" class="form-input block w-full px-3 py-2 text-sm border-gray-300 focus:ring-orange-500 focus:border-orange-500 rounded-md shadow-sm">
                            
                            <button @click="resetFilter(); isFilterOpen = false" class="w-full px-3 py-2 text-sm bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-md shadow-sm transition-colors">
                                Reset Filter
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            {{-- Loop Transaksi (Paginated) --}}
            <template x-for="(transaction, index) in paginatedTransactions" :key="transaction.order_id">
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 mb-6">
            
                    <!-- ✅ HEADER CARD — klik untuk buka halaman detail -->
                    <div 
                        class="p-4 md:p-6 border-b border-gray-200 cursor-pointer hover:bg-gray-50 transition"
                        @click="window.location.href = `{{ route('dashboard.transaction.show', '') }}/${transaction.id}`"
                    >
                        <div class="flex items-start space-x-3">
                            <div class="w-10 h-10 bg-orange-500 rounded-lg flex items-center justify-center flex-shrink-0">
                                <div class="w-5 h-5 bg-white rounded"></div>
                            </div>
                            
                            <div class="flex-1 min-w-0">
                                <h3 class="font-semibold text-gray-800 text-sm md:text-base">
                                    Dari Customer - <span x-text="transaction.nama_lengkap"></span>
                                </h3>
                                <p class="text-xs md:text-sm text-gray-600 mt-1">
                                    No Telp. <span x-text="transaction.phone"></span>
                                </p>
            
                                <div class="mt-2 flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium"
                                        :class="{
                                            'bg-green-100 text-green-800': transaction.status === 'settlement', 
                                            'bg-yellow-100 text-yellow-800': transaction.status === 'pending', 
                                            'bg-red-100 text-red-800': transaction.status !== 'settlement' && transaction.status !== 'pending'
                                        }">
                                        <span x-text="transaction.status.charAt(0).toUpperCase() + transaction.status.slice(1)"></span>
                                    </span>
            
                                    <span class="text-xs text-gray-600">
                                        Order ID: <span x-text="transaction.order_id ?? '-'"></span>
                                    </span>
            
                                    <span class="text-xs text-gray-600">
                                        Tanggal Booking: 
                                        <span 
                                            x-text="transaction.booking_date 
                                            ? new Date(transaction.booking_date).toLocaleDateString('id-ID', 
                                                {day: '2-digit', month: '2-digit', year: 'numeric'}
                                              ) 
                                            : '-'">
                                        </span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
            
                    <!-- ✅ BODY CARD – tombol Snap -->
                    <div class="p-4 md:p-6">
                        <div class="space-y-4">
            
                            <div class="bg-gray-50 rounded-lg p-3 md:p-4">
                                <p class="text-gray-700 text-sm md:text-base">
                                    Terima kasih atas transaksi Anda.
                                </p>
                            </div>
            
                            <div class="border-l-4 border-blue-400 bg-blue-50 pl-4 py-3 rounded-r-lg">
                                <p class="text-blue-700 text-sm md:text-base font-medium"> 
                                    Untuk pelunasan berikut nanti Rp. 
                                    <span x-text="Number(transaction.gross_amount).toLocaleString('id-ID')"></span>
                                </p> 
            
                                <!-- ✅ FIX: Tombol Snap sepenuhnya bebas, tidak dibungkus <a> -->
                                <template x-if="transaction.status === 'pending' && transaction.snap_token">
                                    <button type="button"
                                        @click.stop="openSnap(transaction.snap_token)"
                                        class="mt-2 px-3 py-1.5 text-sm bg-orange-500 hover:bg-orange-600 
                                               text-white rounded-lg shadow transition">
                                        Lanjutkan Pembayaran
                                    </button>
                                </template>
                            </div>
                            
                        </div>
                    </div>

                    <template x-if="transaction.room_type === 'Virtual Office'">
                        <div class="border-t border-gray-200 px-4 md:px-6 py-4 bg-blue-50">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h4 class="font-medium text-gray-700 flex items-center text-sm">
                                        <svg class="w-4 h-4 mr-2 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        Dokumen Virtual Office
                                    </h4>
                                    <p class="text-xs text-gray-500 mt-1"
                                       x-text="getUploadedCount(transaction.id) + '/4 dokumen terupload'">
                                    </p>
                                </div>

                                <button
                                    @click.stop="$dispatch('open-document-upload', { transactionId: transaction.id })"
                                    class="inline-flex items-center px-3 py-1.5 bg-orange-600 text-white text-sm rounded-lg hover:bg-orange-700 transition">
                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                    </svg>
                                    Kelola Dokumen
                                </button>
                            </div>

                            <div class="mt-2 flex flex-wrap gap-1">
                                <template x-for="type in ['ktp', 'npwp', 'akta_perusahaan', 'siup_nib']" :key="type">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium"
                                        :class="{
                                            'bg-green-100 text-green-700': getDocumentStatus(transaction.id, type) === 'verified',
                                            'bg-yellow-100 text-yellow-700': getDocumentStatus(transaction.id, type) === 'pending',
                                            'bg-gray-100 text-gray-500':    getDocumentStatus(transaction.id, type) === 'missing'
                                        }">
                                        <span x-text="getDocumentLabel(type)"></span>
                                        <svg x-show="getDocumentStatus(transaction.id, type) === 'verified'"
                                            class="w-3 h-3 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </span>
                                </template>
                            </div>
                        </div>
                    </template>

                </div>
            </template>

            
            {{-- Message Kosong --}}
            <template x-if="filteredTransactions.length === 0">
                <div class="text-center py-10 text-gray-500">
                    Tidak ada transaksi yang cocok dengan filter.
                </div>
            </template>

            {{-- UNIFIED PAGINATION CONTROLS (ALL SCREEN SIZES) --}}
            <div x-show="totalPages > 1" class="mt-8 mb-6">
                <div class="flex items-center justify-between gap-2">
                    {{-- Previous Button --}}
                    <button @click="prevPage()" 
                            :disabled="currentPage === 1"
                            :class="currentPage === 1 ? 'opacity-50 cursor-not-allowed' : 'hover:bg-gray-100 active:bg-gray-200'"
                            class="flex items-center justify-center px-3 md:px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                        </svg>
                        <span class="hidden sm:inline ml-2">Previous</span>
                    </button>

                    {{-- Page Numbers --}}
                    <div class="flex items-center gap-1">
                        <template x-for="page in pageNumbers" :key="page">
                            <div>
                                <button x-show="page !== '...'"
                                        @click="goToPage(page)"
                                        :class="page === currentPage ? 'bg-orange-500 text-white border-orange-500' : 'bg-white text-gray-700 hover:bg-gray-100 border-gray-300'"
                                        class="px-3 md:px-4 py-2 text-sm font-medium border rounded-lg transition-colors"
                                        x-text="page">
                                </button>
                                <span x-show="page === '...'" class="px-1 md:px-2 text-gray-500 text-sm">...</span>
                            </div>
                        </template>
                    </div>

                    {{-- Next Button --}}
                    <button @click="nextPage()" 
                            :disabled="currentPage === totalPages"
                            :class="currentPage === totalPages ? 'opacity-50 cursor-not-allowed' : 'hover:bg-gray-100 active:bg-gray-200'"
                            class="flex items-center justify-center px-3 md:px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg transition-colors">
                        <span class="hidden sm:inline mr-2">Next</span>
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </button>
                </div>
            </div>
            <!--message area-->
            <div
                     class="fixed"
                     style="
                        position: fixed !important;
                        bottom: 24px !important;
                        right: 24px !important;
                        left: auto !important;
                        top: auto !important;
                        margin: 0 !important;
                        padding: 0 !important;
                        transform: none !important;
                        z-index: 9999 !important;
                     ">

                        <!-- Floating Button -->
                        <div x-show="!isChatOpen"
                             @click="openChat"
                             class="cursor-pointer">
                            <div class="relative">
                                <!-- Main Button -->
                                <div class="bg-orange-500 text-white p-4 rounded-full shadow-xl hover:shadow-2xl hover:bg-orange-600 transition-all duration-300 hover:scale-110">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0 4.418 4.03-8 9-8s9 3.582 9 8z"/>
                                    </svg>
                                </div>

                                <!-- Unread Badge -->
                                <div x-show="totalUnreadCount > 0"
                                     class="absolute -top-1 -right-1 bg-red-500 text-white text-xs font-bold rounded-full w-6 h-6 flex items-center justify-center animate-pulse shadow-lg">
                                    <span x-text="totalUnreadCount"></span>
                                </div>
                            </div>

                            <!-- Button Label -->
                            <div class="text-xs text-center mt-2 text-gray-600 font-medium bg-white/80 backdrop-blur-sm px-2 py-1 rounded-full">
                                Support Chat
                            </div>
                        </div>

                        <!-- Chat Modal -->
                        <div x-show="isChatOpen"
                         x-transition:enter="transition ease-out duration-300"
                         x-transition:enter-start="opacity-0 scale-95 translate-y-4"
                         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-200"
                         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                         x-transition:leave-end="opacity-0 scale-95 translate-y-4"
                         class="absolute bottom-20 right-0 bg-white rounded-2xl shadow-2xl z-50 border border-gray-200 overflow-hidden"
                         style="width: 400px;">

                            <!-- Header -->
                            <div class="bg-gradient-to-r from-orange-500 to-orange-600 text-white p-4">
                                <div class="flex justify-between items-center">
                                    <div class="flex items-center">
                                        <div class="w-10 h-10 bg-white rounded-full flex items-center justify-center mr-3">
                                            <span class="text-orange-500 font-bold text-lg">UO</span>
                                        </div>
                                        <div>
                                            <h3 class="font-bold">Urban Office Support</h3>
                                            <p class="text-xs opacity-90">Online • Siap membantu</p>
                                        </div>
                                    </div>
                                    <button @click="closeChat"
                                            class="text-white hover:text-gray-200 p-1 rounded-full hover:bg-white/10">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <!-- Chat Body -->
                            <div class="flex-1 overflow-y-auto bg-gray-50 p-4" x-ref="chatBody"
                                 style="height: calc(520px - 180px);">

                                <!-- Loading State -->
                                <template x-if="isLoadingChatMessages">
                                    <div class="flex flex-col items-center justify-center h-full py-10">
                                        <div class="animate-spin rounded-full h-10 w-10 border-b-2 border-orange-500 mb-4"></div>
                                        <p class="text-sm text-gray-500">Memuat percakapan...</p>
                                    </div>
                                </template>

                                <!-- Empty State (no loading, no messages) -->
                                <template x-if="!isLoadingChatMessages && (!chatMessages || chatMessages.length === 0)">
                                    <div class="flex flex-col items-center justify-center h-full text-center py-10">
                                        <div class="w-16 h-16 bg-orange-100 rounded-full flex items-center justify-center mb-4">
                                            <svg class="w-8 h-8 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                      d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0 4.418 4.03-8 9-8s9 3.582 9 8z"/>
                                            </svg>
                                        </div>
                                        <h5 class="font-medium text-gray-800 mb-2">Belum ada percakapan</h5>
                                        <p class="text-sm text-gray-600 max-w-xs">Mulai percakapan dengan mengetik di bawah</p>
                                    </div>
                                </template>

                                <!-- Messages List -->
                                <template x-if="!isLoadingChatMessages && chatMessages && chatMessages.length > 0">
                                    <div class="space-y-4">
                                        <!-- Welcome indicator -->
                                        <div class="text-center">
                                            <span class="inline-block bg-gray-100 text-gray-600 text-xs px-3 py-1 rounded-full">
                                                Percakapan dimulai
                                            </span>
                                        </div>

                                        <!-- Messages -->
                                        <template x-for="msg in chatMessages" :key="msg.id">
                                            <div class="flex" :class="msg.sender_id == {{ auth()->id() }} ? 'justify-end' : 'justify-start'">
                                                <div class="max-w-[85%]">
                                                    <!-- Message Bubble -->
                                                    <div :class="msg.sender_id == {{ auth()->id() }}
                                                        ? 'bg-orange-500 text-white rounded-2xl rounded-br-none'
                                                        : 'bg-white text-gray-800 rounded-2xl rounded-bl-none border border-gray-200'"
                                                        class="px-4 py-3 shadow-sm">

                                                        <!-- Sender & Time -->
                                                        <div class="flex justify-between items-start mb-2">
                                                            <span class="text-xs font-medium"
                                                                  x-text="msg.sender_id == {{ auth()->id() }} ? 'Anda' : (msg.sender?.name || 'Admin')">
                                                            </span>
                                                            <span class="text-xs opacity-75 ml-2 whitespace-nowrap"
                                                                  x-text="formatMessageTime(msg.created_at)">
                                                            </span>
                                                        </div>

                                                        <!-- Message Content -->
                                                        <p class="text-sm whitespace-pre-wrap" x-text="msg.message"></p>

                                                        <!-- Attachment -->
                                                        <template x-if="msg.attachment_url">
                                                            <div class="mt-3 pt-3" :class="msg.sender_id == {{ auth()->id() }} ? 'border-t border-white/20' : 'border-t border-gray-200'">
                                                                <div class="flex items-center gap-3">
                                                                    <!-- Image Preview -->
                                                                    <template x-if="msg.attachment_mime && msg.attachment_mime.startsWith('image/')">
                                                                        <img :src="msg.attachment_url"
                                                                             :alt="msg.attachment_name"
                                                                             class="w-16 h-16 object-cover rounded-lg cursor-pointer hover:opacity-90 transition-opacity"
                                                                             @click="window.open(msg.attachment_url, '_blank')">
                                                                    </template>

                                                                    <!-- File Icon for non-images -->
                                                                    <template x-if="!msg.attachment_mime || !msg.attachment_mime.startsWith('image/')">
                                                                        <div class="w-12 h-12 rounded-lg flex items-center justify-center"
                                                                             :class="msg.sender_id == {{ auth()->id() }} ? 'bg-white/20' : 'bg-gray-100'">
                                                                            <svg class="w-6 h-6" :class="msg.sender_id == {{ auth()->id() }} ? 'text-white' : 'text-gray-600'" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                                            </svg>
                                                                        </div>
                                                                    </template>

                                                                    <!-- File Info -->
                                                                    <div class="flex-1 min-w-0">
                                                                        <a :href="msg.attachment_url"
                                                                           target="_blank"
                                                                           class="text-xs font-medium truncate block hover:underline"
                                                                           :class="msg.sender_id == {{ auth()->id() }} ? 'text-white hover:text-gray-200' : 'text-gray-700 hover:text-gray-900'"
                                                                           x-text="msg.attachment_name">
                                                                        </a>
                                                                        <div class="flex items-center gap-2 mt-1">
                                                                            <span class="text-xs"
                                                                                  :class="msg.sender_id == {{ auth()->id() }} ? 'text-white/75' : 'text-gray-500'"
                                                                                  x-text="formatFileSize(msg.attachment_size)">
                                                                            </span>
                                                                            <span class="text-xs"
                                                                                  :class="msg.sender_id == {{ auth()->id() }} ? 'text-white/75' : 'text-gray-500'"
                                                                                  x-text="msg.attachment_mime">
                                                                            </span>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </template>
                                                    </div>

                                                    <!-- Read Status & Time -->
                                                    <div class="mt-1 flex items-center gap-2"
                                                         :class="msg.sender_id == {{ auth()->id() }} ? 'justify-end' : 'justify-start'">

                                                        <!-- Read Status (only for my messages) -->
                                                        <template x-if="msg.sender_id == {{ auth()->id() }}">
                                                            <span class="text-xs text-gray-500"
                                                                  x-text="msg.is_read ? '✓✓ Dibaca' : '✓ Terkirim'">
                                                            </span>
                                                        </template>

                                                        <!-- Read Time -->
                                                        <template x-if="msg.read_at">
                                                            <span class="text-xs text-gray-400"
                                                                  x-text="'Dibaca: ' + formatMessageTime(msg.read_at)">
                                                            </span>
                                                        </template>
                                                    </div>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>

                            <!-- Chat Input -->
                            <div class="border-t border-gray-200 bg-white p-4">
                                <!-- Message Form -->
                                <form @submit.prevent="sendChatMessage" class="space-y-3">
                                    <div class="relative">
                                        <textarea x-model="newChatMessage"
                                                  placeholder="Ketik pesan Anda..."
                                                  class="w-full px-4 py-3 pr-12 text-sm border border-gray-300 rounded-xl focus:ring-2 focus:ring-orange-500 focus:border-orange-500 resize-none"
                                                  rows="2"
                                                  :disabled="isSendingChatMessage"
                                                  @keydown.enter.prevent="if(!$event.shiftKey) sendChatMessage()"
                                                  x-ref="chatInput"></textarea>

                                        <!-- Character Counter -->
                                        <div class="absolute bottom-2 right-2">
                                            <span class="text-xs"
                                                  :class="newChatMessage.length > 1000 ? 'text-red-500 font-bold' : 'text-gray-400'">
                                                <span x-text="newChatMessage.length"></span>/1000
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Attachment Preview -->
                                    <template x-if="attachmentPreview">
                                        <div class="bg-orange-50 border border-orange-200 rounded-lg p-3">
                                            <div class="flex items-center justify-between">
                                                <div class="flex items-center gap-2">
                                                    <svg class="w-5 h-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                                                    </svg>
                                                    <div class="text-sm text-orange-800">
                                                        <span x-text="attachmentPreview.name" class="font-medium"></span>
                                                        <span class="text-xs text-orange-600 ml-2"
                                                              x-text="formatFileSize(attachmentPreview.size)"></span>
                                                    </div>
                                                </div>
                                                <button type="button"
                                                        @click="attachmentPreview = null"
                                                        class="text-orange-600 hover:text-orange-800">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                                    </svg>
                                                </button>
                                            </div>
                                        </div>
                                    </template>

                                    <!-- Action Buttons -->
                                    <div class="flex items-center justify-between">
                                        <!-- Attachment Button -->
                                        <div class="flex items-center gap-2">
                                            <label class="cursor-pointer">
                                                <input type="file"
                                                       @change="handleAttachmentChange($event)"
                                                       class="hidden"
                                                       accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.txt"
                                                       x-ref="fileInput">
                                                <div class="p-2 text-gray-600 hover:text-orange-600 hover:bg-orange-50 rounded-lg transition-colors"
                                                     title="Lampirkan file">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                                                    </svg>
                                                </div>
                                            </label>
                                            <span class="text-xs text-gray-500">Max 5MB</span>
                                        </div>

                                        <!-- Send Button -->
                                        <button type="submit"
                                                :disabled="isSendingChatMessage || !newChatMessage.trim()"
                                                class="px-5 py-2.5 bg-orange-500 text-white text-sm font-medium rounded-xl hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed transition-all flex items-center gap-2">
                                            <template x-if="!isSendingChatMessage">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                          d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                                                </svg>
                                            </template>
                                            <template x-if="isSendingChatMessage">
                                                <svg class="animate-spin w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"/>
                                                </svg>
                                            </template>
                                            <span x-text="isSendingChatMessage ? 'Mengirim...' : 'Kirim'"></span>
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
            </div>

        </div>
    </div>
</div>

{{-- POP-UP NOTIFICATION --}}
@if(session('success') || session('error') || session('warning'))
<div id="paymentNotification" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full transform transition-all duration-300 scale-95 opacity-0" 
         id="notificationModal">
        
        <div class="p-8 text-center">
            @if(session('success'))
                <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-green-100 mb-4">
                    <svg class="h-10 w-10 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                </div>
                <h3 class="text-2xl font-bold text-gray-900 mb-3">Berhasil!</h3>
                <p class="text-gray-600 text-base">{{ session('success') }}</p>
                
            @elseif(session('error'))
                <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-red-100 mb-4">
                    <svg class="h-10 w-10 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </div>
                <h3 class="text-2xl font-bold text-gray-900 mb-3">Gagal</h3>
                <p class="text-gray-600 text-base">{{ session('error') }}</p>
                
            @elseif(session('warning'))
                <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-yellow-100 mb-4">
                    <svg class="h-10 w-10 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                </div>
                <h3 class="text-2xl font-bold text-gray-900 mb-3">Perhatian</h3>
                <p class="text-gray-600 text-base">{{ session('warning') }}</p>
            @endif
        </div>

        <div class="px-8 pb-8">
            <button onclick="closeNotification()" 
                class="w-full px-6 py-3 text-white font-semibold rounded-xl transition-all duration-200 transform hover:scale-105 active:scale-95
                @if(session('success')) bg-green-600 hover:bg-green-700 shadow-lg shadow-green-500/50
                @elseif(session('error')) bg-red-600 hover:bg-red-700 shadow-lg shadow-red-500/50
                @else bg-yellow-600 hover:bg-yellow-700 shadow-lg shadow-yellow-500/50 @endif">
                Tutup
            </button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const notification = document.getElementById('paymentNotification');
    const modal = document.getElementById('notificationModal');
    
    if (notification && modal) {
        document.body.style.overflow = 'hidden';
        setTimeout(() => {
            modal.classList.remove('scale-95', 'opacity-0');
            modal.classList.add('scale-100', 'opacity-100');
        }, 100);
        setTimeout(() => {
            closeNotification();
        }, 5000);
    }
});

function closeNotification() {
    const notification = document.getElementById('paymentNotification');
    const modal = document.getElementById('notificationModal');
    
    if (notification && modal) {
        document.body.style.overflow = '';
        modal.classList.remove('scale-100', 'opacity-100');
        modal.classList.add('scale-95', 'opacity-0');
        setTimeout(() => {
            notification.remove();
        }, 300);
    }
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeNotification();
    }
});

document.getElementById('paymentNotification')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeNotification();
    }
});
</script>

<style>
    /* Untuk scrollbar yang lebih clean */
    .messages-container::-webkit-scrollbar {
        width: 6px;
    }

    .messages-container::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 10px;
    }

    .messages-container::-webkit-scrollbar-thumb {
        background: #c1c1c1;
        border-radius: 10px;
    }

    .messages-container::-webkit-scrollbar-thumb:hover {
        background: #a1a1a1;
    }
</style>
@endif

@include('layouts.components.document-upload-modal')

<script>
document.addEventListener('open-document-upload', (event) => {
    function openModalWithRetry(transactionId, retryCount = 0) {
        const store = Alpine.store('documentModal');
        if (store) {
            store.isOpen = false;
            store.transactionId = null;
            setTimeout(() => store.open(transactionId), 50);
        } else if (retryCount < 10) {
            setTimeout(() => openModalWithRetry(transactionId, retryCount + 1), 100);
        }
    }
    openModalWithRetry(event.detail.transactionId);
});
</script>

@endsection
