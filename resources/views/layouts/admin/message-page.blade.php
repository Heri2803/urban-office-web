@extends('layouts.admin')

@section('content')
<div class="min-h-screen bg-gray-100" x-data="messageManager()" x-init="init()">
    <div class="flex h-screen">
        <!-- Sidebar: WhatsApp Style -->
        <div class="w-full md:w-1/3 lg:w-1/4 bg-white border-r border-gray-300 flex flex-col h-screen" 
             :class="{ 'hidden md:flex': selectedConversation, 'flex': !selectedConversation }">
            
            <!-- Header Sidebar -->
            <div class="p-3 bg-whatsapp-green">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-4">
                        <!-- Avatar User -->
                        <div class="w-10 h-10 rounded-full bg-white flex items-center justify-center">
                            <i class="fas fa-user text-whatsapp-green"></i>
                        </div>
                        <span class="text-white font-semibold">Urban Office Message</span>
                    </div>
                    <div class="flex items-center space-x-4">
                        <button class="text-white hover:bg-white/20 p-2 rounded-full">
                            <i class="fas fa-users"></i>
                        </button>
                        <button class="text-white hover:bg-white/20 p-2 rounded-full">
                            <i class="fas fa-ellipsis-v"></i>
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- New Message & Search -->
            <div class="p-3 bg-gray-50 border-b border-gray-300">
                <div class="flex space-x-2">
                    <button @click="showNewMessage = !showNewMessage" 
                            class="flex-1 bg-whatsapp-green text-white px-3 py-2 rounded-lg text-sm font-medium hover:bg-orange-600 transition-colors flex items-center justify-center gap-2">
                        <i class="fas fa-plus"></i>
                        <span>Percakapan Baru</span>
                    </button>
                </div>
                
                <!-- New Message Form -->
                <div x-show="showNewMessage" 
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 transform -translate-y-2"
                     x-transition:enter-end="opacity-100 transform translate-y-0"
                     x-cloak 
                     class="mt-3 p-3 bg-white rounded-lg shadow-lg border border-gray-200">
                    
                    <div class="space-y-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Pilih Penerima</label>
                            <select x-model="selectedUserId"
                                    @change="console.log('🔄 Dropdown changed to:', selectedUserId)"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-whatsapp-green focus:border-transparent text-sm">
                                <option value="">Pilih Kontak</option>
                                <template x-for="user in users" :key="user.id">
                                    <option :value="user.id" x-text="user.name + ' (' + user.role_badge.label + ')'"></option>
                                </template>
                            </select>
                        </div>
                        
                        <div>
                            <textarea x-model="newMessage" 
                                      class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-whatsapp-green focus:border-transparent text-sm resize-none" 
                                      placeholder="Tulis pesan..." 
                                      rows="3"></textarea>
                        </div>
                        
                        <div class="flex justify-between items-center gap-2">
                            <div>
                                <input type="file"
                                   @change="previewNewAttachment"
                                   accept="image/*,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                                   class="hidden"
                                   id="newAttachment">
                                <label for="newAttachment" class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 cursor-pointer transition-colors">
                                    <i class="fas fa-paperclip text-gray-600 text-sm"></i>
                                </label>
                                <div x-show="newFile" class="mt-2">
                                    <div class="relative inline-block">

                                        <!-- Image preview -->
                                        <template x-if="newPreviewUrl">
                                            <img :src="newPreviewUrl" class="h-12 w-12 object-cover rounded border-2 border-gray-300">
                                        </template>

                                        <!-- File preview (PDF/Word/Excel) -->
                                        <template x-if="!newPreviewUrl && newFile">
                                            <div class="h-12 w-12 rounded border-2 border-gray-300 flex flex-col items-center justify-center"
                                                 :class="getFilePreviewBg(newFile)">
                                                <i :class="getFilePreviewIcon(newFile)" class="text-lg"></i>
                                            </div>
                                        </template>

                                        <button @click="removeNewPreview" type="button"
                                                class="absolute -top-1 -right-1 bg-red-500 text-white rounded-full w-4 h-4 flex items-center justify-center">
                                            <i class="fas fa-times" style="font-size:9px"></i>
                                        </button>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-1 truncate max-w-32" x-text="newFile ? newFile.name : ''"></p>
                                </div>
                            </div>
                            <button @click="sendNewMessage" 
                                    :disabled="!selectedUserId || !newMessage.trim()" 
                                    :class="!selectedUserId || !newMessage.trim() ? 'opacity-50 cursor-not-allowed' : 'hover:bg-green-600'"
                                    class="flex-1 bg-whatsapp-green text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors flex items-center justify-center gap-2">
                                <i class="fas fa-paper-plane text-xs"></i>
                                Kirim
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Conversations List -->
            <div class="flex-1 overflow-y-auto bg-white">
                <template x-for="conversation in conversations" :key="conversation.user_id">
                    <div @click="selectConversation(conversation.user_id)"
                         :class="{'bg-gray-100': selectedConversationId === conversation.user_id}"
                         class="flex items-center p-3 border-b border-gray-100 hover:bg-gray-50 cursor-pointer transition-colors">
                        
                        <!-- Avatar -->
                        <div class="relative">
                            <div class="w-12 h-12 rounded-full bg-whatsapp-green flex items-center justify-center text-white font-semibold">
                                <span x-text="conversation.user_name.charAt(0).toUpperCase()"></span>
                            </div>
                            <div x-show="conversation.unread_count > 0" 
                                 class="absolute -top-1 -right-1 bg-red-500 text-white text-xs font-bold rounded-full w-5 h-5 flex items-center justify-center animate-pulse">
                                <span x-text="conversation.unread_count"></span>
                            </div>
                        </div>
                        
                        <!-- Conversation Info -->
                        <div class="ml-3 flex-1 min-w-0">
                            <div class="flex justify-between items-baseline">
                                <h4 class="font-medium text-gray-800 truncate" x-text="conversation.user_name"></h4>
                                <span class="text-xs text-gray-500 whitespace-nowrap ml-2" x-text="conversation.last_message_time"></span>
                            </div>
                            <div class="flex items-center justify-between">
                                <p class="text-sm text-gray-600 truncate" x-text="conversation.last_message"></p>
                                <span x-show="conversation.unread_count > 0" 
                                      class="ml-2">
                                    <i class="fas fa-check-double text-blue-500 text-xs"></i>
                                </span>
                            </div>
                            <div class="mt-1">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-800" 
                                      x-text="conversation.role"></span>
                            </div>
                        </div>
                    </div>
                </template>
                
                <div x-show="conversations.length === 0" class="flex flex-col items-center justify-center h-full p-8">
                    <div class="text-center">
                        <i class="fas fa-comments text-gray-300 text-4xl mb-3"></i>
                        <p class="text-gray-500">Tidak ada percakapan</p>
                        <p class="text-gray-400 text-sm mt-1">Mulai percakapan baru!</p>
                    </div>
                </div>
            </div>
            
            <!-- Broadcast Section -->
            <div class="p-3 border-t border-gray-300 bg-gray-50">
                <div class="space-y-3">
                    <!-- Textarea -->
                    <textarea x-model="broadcastMessage" 
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-transparent text-sm resize-none" 
                            placeholder="Tulis broadcast message..." 
                            rows="2"></textarea>
                    <!-- ✅ TAMBAHKAN: Preview Image (tampil jika ada gambar) -->
                    <div x-show="broadcastPreviewUrl" 
                        x-cloak
                        class="relative inline-block">
                        <img :src="broadcastPreviewUrl" 
                            alt="Preview" 
                            class="h-16 w-16 object-cover rounded-lg border-2 border-gray-300"
                            style="max-height: 64px; max-width: 64px;">
                        <button @click="removeBroadcastPreview" 
                                type="button"
                                class="absolute -top-1 -right-1 bg-red-500 text-white rounded-full w-5 h-5 flex items-center justify-center hover:bg-red-600 transition-colors shadow-md">
                            <i class="fas fa-times" style="font-size: 10px;"></i>
                        </button>
                    </div>
                    <!-- Button Actions -->
                    <div class="flex items-center gap-2">
                        <input type="file" 
                           @change="previewBroadcastAttachment"
                           accept="image/*,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                           class="hidden"
                           id="broadcastAttachment">
                        <label for="broadcastAttachment" 
                               class="inline-flex items-center px-3 py-1.5 border border-gray-300 rounded-lg hover:border-amber-500 hover:bg-amber-50 cursor-pointer transition-colors text-sm gap-2">
                            <i class="fas fa-paperclip text-gray-600"></i>
                            <span>Lampiran</span>
                        </label>

                        <button @click="sendBroadcast" 
                                :disabled="!broadcastMessage.trim()" 
                                :class="!broadcastMessage.trim() ? 'opacity-50 cursor-not-allowed' : 'hover:bg-orange-300'"
                                class="flex-1 bg-orange-400 text-white px-3 py-1.5 rounded-lg text-sm font-medium transition-colors flex items-center justify-center gap-2">
                            <i class="fas fa-bullhorn text-xs"></i>
                            Send Broadcast
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Chat Area -->
        <div class="flex-1 flex flex-col h-screen" 
             :class="{ 'hidden md:flex': !selectedConversation, 'flex': selectedConversation }">
            
            <!-- Chat Header -->
            <div class="bg-whatsapp-green p-3 flex items-center justify-between">
                <!-- Back Button for Mobile -->
                <button @click="selectedConversation = null" 
                        class="md:hidden text-white mr-3">
                    <i class="fas fa-arrow-left"></i>
                </button>
                
                <div class="flex items-center">
                    <!-- Avatar -->
                    <div class="relative">
                            <div class="w-12 h-12 rounded-full bg-whatsapp-green flex items-center justify-center text-white font-semibold">
                                <span x-text="conversation.user_name.charAt(0).toUpperCase()"></span>
                            </div>
                            <div x-show="conversation.unread_count > 0" 
                                 class="absolute -top-1 -right-1 bg-red-500 text-white text-xs font-bold rounded-full w-5 h-5 flex items-center justify-center animate-pulse">
                                <span x-text="conversation.unread_count"></span>
                            </div>
                        </div>
                    
                    <!-- Contact Info -->
                    <div class="ml-3">
                        <h3 class="text-white font-semibold" 
                            x-text="selectedConversation ? selectedConversation.user_name : 'Pilih Percakapan'"></h3>
                        <p class="text-white/90 text-sm" x-text="selectedConversation?.role || ''"></p>
                    </div>
                </div>
                
                <!-- Header Actions -->
                <div class="flex items-center space-x-4">
                    <button class="text-white hover:bg-white/20 p-2 rounded-full">
                        <i class="fas fa-phone-alt"></i>
                    </button>
                    <button class="text-white hover:bg-white/20 p-2 rounded-full">
                        <i class="fas fa-video"></i>
                    </button>
                    <button class="text-white hover:bg-white/20 p-2 rounded-full">
                        <i class="fas fa-ellipsis-v"></i>
                    </button>
                </div>
            </div>
            
            <!-- Messages Container -->
            <div class="flex-1 overflow-y-auto bg-whatsapp-bg p-4" id="messagesContainer">
                <!-- Date Separator -->
                <div class="text-center my-4">
                    <span class="bg-gray-300 text-gray-600 text-xs px-3 py-1 rounded-full">Hari Ini</span>
                </div>
                
                <!-- Messages -->
                <template x-for="msg in messages" :key="msg.id">
                    <div :class="{'flex justify-end': msg.is_sender, 'flex justify-start': !msg.is_sender}"
                         class="mb-3">
                        
                        <!-- Message Bubble -->
                        <div class="max-w-[70%] md:max-w-[60%] relative">
                            <div :class="{'bg-whatsapp-sender rounded-tr-none': msg.is_sender, 
                                          'bg-white rounded-tl-none': !msg.is_sender}"
                                 class="rounded-2xl p-3 shadow-sm">
                                
                                <!-- Message Content -->
                                <p class="text-sm md:text-base" x-text="msg.message"></p>
                                
                                <!-- Attachment -->
                                <div x-show="msg.attachment" class="mt-2">
                                    <a :href="msg.attachment" 
                                       target="_blank"
                                       class="block"
                                       @click.prevent="msg.is_image ? previewImage(msg.attachment) : null">
                                        
                                        <!-- UNTUK GAMBAR -->
                                        <div x-show="msg.is_image" 
                                            class="rounded-lg overflow-hidden bg-gray-50 border border-gray-200 group cursor-pointer">
                                            
                                            <div class="relative" 
                                                :class="{
                                                    'max-w-xs': msg.image_width > msg.image_height,
                                                    'max-w-sm': msg.image_width === msg.image_height,
                                                    'max-w-xs': msg.image_width < msg.image_height
                                                }">
                                                
                                                <!-- Loading Skeleton -->
                                                <div x-show="!msg.image_loaded" 
                                                    class="absolute inset-0 bg-gradient-to-r from-gray-100 via-gray-200 to-gray-100 animate-pulse rounded-lg"></div>
                                                
                                                <!-- Gambar Aktual -->
                                                <img :src="msg.attachment" 
                                                    :alt="msg.attachment_name || 'Gambar pesan'"
                                                    class="rounded-lg w-full max-h-80 object-contain transition-opacity duration-300"
                                                    :class="{'opacity-0': !msg.image_loaded, 'opacity-100': msg.image_loaded}"
                                                    @load="msg.image_loaded = true"
                                                    loading="lazy">
                                                
                                                <!-- Overlay Preview -->
                                                <div class="absolute inset-0 bg-black/0 group-hover:bg-black/10 transition-all duration-300 flex items-center justify-center opacity-0 group-hover:opacity-100">
                                                    <div class="bg-black/70 text-white px-3 py-1 rounded-full text-sm">
                                                        <i class="fas fa-expand mr-1"></i> Preview
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <!-- Caption -->
                                            <div x-show="msg.attachment_name && msg.attachment_name !== 'image.png'" 
                                                class="text-xs text-gray-500 mt-1 px-2 pb-1 truncate">
                                                <i class="fas fa-image mr-1"></i>
                                                <span x-text="msg.attachment_name"></span>
                                            </div>
                                        </div>
                                        
                                        <!-- UNTUK FILE NON-GAMBAR (PDF / Word / Excel) -->
                                        <div x-show="!msg.is_image" 
                                            class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg border border-gray-200 hover:bg-gray-100 transition-colors group">

                                            <!-- Icon dinamis berdasarkan attachment_type -->
                                            <div class="w-10 h-10 rounded-lg flex items-center justify-center flex-shrink-0"
                                                :class="{
                                                    'bg-red-500':     msg.attachment_type === 'pdf',
                                                    'bg-blue-500':    msg.attachment_type === 'word',
                                                    'bg-emerald-500': msg.attachment_type === 'excel',
                                                    'bg-orange-400':  !msg.attachment_type
                                                }">
                                                <i class="text-white text-sm"
                                                   :class="msg.attachment_icon || 'fas fa-file'"></i>
                                            </div>

                                            <!-- File Info -->
                                            <div class="flex-1 min-w-0">
                                                <div class="text-sm font-medium text-gray-800 truncate" 
                                                     x-text="msg.attachment_name || 'File'"></div>
                                                <div class="text-xs text-gray-500 flex items-center gap-1">
                                                    <span x-text="msg.attachment_size || ''"></span>
                                                    <span x-show="msg.attachment_type"
                                                          class="uppercase font-medium"
                                                          x-text="msg.attachment_type ? '· ' + msg.attachment_type : ''"></span>
                                                </div>
                                            </div>

                                            <!-- Download Icon -->
                                            <div class="text-gray-400 opacity-0 group-hover:opacity-100 transition-opacity flex-shrink-0">
                                                <i class="fas fa-download"></i>
                                            </div>
                                        </div>
                                    </a>
                                </div>
                                
                                <!-- Timestamp & Status -->
                                <div class="flex justify-end items-center gap-1 mt-1">
                                    <small class="text-xs opacity-75" 
                                           x-text="msg.time_ago"></small>
                                    <span x-show="msg.is_sender && msg.is_edited" 
                                          class="text-xs opacity-75 italic">(diedit)</span>

                                    <!-- Status icon -->
                                    <span x-show="msg.is_sender" class="ml-1">
                                        <!-- Sending spinner -->
                                        <span x-show="msg.is_sending">
                                            <i class="fas fa-circle-notch fa-spin text-xs opacity-75"></i>
                                        </span>
                                        <!-- Failed -->
                                        <span x-show="msg.is_failed && !msg.is_sending"
                                              :title="msg.fail_reason">
                                            <i class="fas fa-exclamation-circle text-xs text-red-500"></i>
                                        </span>
                                        <!-- Sent -->
                                        <span x-show="!msg.is_sending && !msg.is_failed">
                                            <i class="fas fa-check text-xs opacity-75"></i>
                                        </span>
                                    </span>
                                </div>
                            </div>
                            
                            <!-- Message Options -->
                            <div x-show="msg.is_sender" 
                                 class="absolute -right-8 top-1/2 transform -translate-y-1/2 opacity-0 hover:opacity-100 transition-opacity">
                                <div class="flex flex-col gap-1">
                                    <button @click="startEditMessage(msg)" 
                                            class="w-6 h-6 bg-gray-600 text-white rounded-full flex items-center justify-center hover:bg-gray-700">
                                        <i class="fas fa-edit text-xs"></i>
                                    </button>
                                    <button @click="deleteMessage(msg.id)" 
                                            class="w-6 h-6 bg-red-500 text-white rounded-full flex items-center justify-center hover:bg-red-600">
                                        <i class="fas fa-trash text-xs"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
                
                <!-- Empty State -->
                <div x-show="messages.length === 0 && selectedConversation" 
                     class="flex flex-col items-center justify-center h-full">
                    <div class="text-center">
                        <div class="w-20 h-20 bg-whatsapp-green/20 rounded-full flex items-center justify-center mb-4">
                            <i class="fas fa-comment-dots text-whatsapp-green text-3xl"></i>
                        </div>
                        <p class="text-gray-500 text-lg">Mulai percakapan</p>
                        <p class="text-gray-400 text-sm mt-1">Kirim pesan pertama Anda!</p>
                    </div>
                </div>
                
                <!-- Loading -->
                <div x-show="isLoading && messages.length === 0" 
                     class="flex items-center justify-center h-full">
                    <div class="text-center">
                        <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-whatsapp-green mb-2"></div>
                        <p class="text-gray-500">Memuat pesan...</p>
                    </div>
                </div>
            </div>

            <!-- Message Input -->
            <div class="bg-gray-100 p-3 border-t border-gray-300">

            <!-- Edit Message Modal -->
            <div x-show="editingMessageId" 
                x-cloak
                class="fixed inset-0 bg-black/50 flex items-center justify-center p-4 z-50">
                
                <div class="bg-white rounded-xl w-full max-w-md" 
                    @click.away="cancelEdit">
                    
                    <div class="p-4 border-b">
                        <h3 class="font-semibold text-gray-800">Edit Pesan</h3>
                    </div>
                    
                    <div class="p-4">
                        <textarea x-model="editMessageText" 
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent resize-none"
                                rows="3"
                                x-ref="editTextarea"
                                x-init="$watch('editingMessageId', value => value && $nextTick(() => $refs.editTextarea.focus()))"></textarea>
                        
                        <div class="flex justify-end gap-2 mt-4">

                            <!-- Batal -->
                            <button @click="cancelEdit" 
                                    class="px-4 py-2 border border-orange-500 text-orange-500 rounded-lg hover:bg-orange-100 flex items-center gap-2">
                                
                                <!-- X ICON -->
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>

                                Batal
                            </button>

                            <!-- Simpan -->
                            <button @click="saveEditMessage" 
                                    :disabled="!editMessageText.trim()"
                                    :class="!editMessageText.trim() ? 'opacity-50 cursor-not-allowed' : 'hover:bg-orange-600'"
                                    class="px-4 py-2 bg-orange-500 text-white rounded-lg flex items-center gap-2">

                                <!-- CHECK ICON -->
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>

                                Simpan
                            </button>

                        </div>
                    </div>
                </div>
            </div>

            <!-- Reply Form -->
            <form @submit.prevent="sendReply" class="flex items-center gap-2">

                <!-- Emoji & Attachment -->
                <div class="flex items-center gap-1">

                    <!-- Emoji Button -->
                    <!-- <button type="button" 
                            class="w-10 h-10 rounded-full flex items-center justify-center bg-orange-500 text-white hover:bg-orange-600">

                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.828 14.828A4 4 0 0112 16a4 4 0 01-2.828-1.172M9 9h.01M15 9h.01M21 12A9 9 0 113 12a9 9 0 0118 0z" />
                        </svg>

                    </button> -->

                    <!-- Attachment Button -->
                    <input type="file"
                       @change="previewReplyAttachment"
                       accept="image/*,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                       class="hidden"
                       id="replyAttachment">

                    <label for="replyAttachment"
                        class="w-10 h-10 rounded-full flex items-center justify-center bg-orange-500 text-white cursor-pointer hover:bg-orange-600">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.4 6.4a6 6 0 008.486 8.486L20.5 13" />
                        </svg>
                    </label>

                        <!-- PAPERCLIP ICON -->
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12.5V7a4 4 0 00-8 0v7a3 3 0 006 0v-6" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12v5a5 5 0 0010 0v-5" />
                        </svg>

                    </label>
                </div>
                
                <!-- Message Input -->
                <div class="flex-1 relative">
                    <textarea x-model="replyMessage" 
                        @keydown.enter.prevent="if(!$event.shiftKey) sendReply()"
                        class="w-full px-4 py-3 border border-gray-300 rounded-full focus:ring-2 focus:ring-orange-500 focus:border-transparent resize-none"
                        placeholder="Ketik pesan... (Shift+Enter untuk baris baru)"
                        rows="1"
                        x-ref="replyTextarea"></textarea>

                    
                    <!-- Preview Attachment (Image & File) -->
                    <div x-show="replyPreviewUrl || replyFile"
                         class="absolute -top-20 left-0 bg-white p-2 rounded-lg shadow-lg border">
                        <div class="relative">

                            <!-- Preview jika image -->
                            <template x-if="replyPreviewUrl">
                                <img :src="replyPreviewUrl" alt="Preview" class="rounded w-20 h-20 object-cover">
                            </template>

                            <!-- Preview jika file (PDF/Word/Excel) -->
                            <template x-if="!replyPreviewUrl && replyFile">
                                <div class="w-20 h-20 rounded flex flex-col items-center justify-center gap-1"
                                     :class="getFilePreviewBg(replyFile)">
                                    <i :class="getFilePreviewIcon(replyFile)" class="text-2xl"></i>
                                    <span class="text-xs text-center px-1 truncate w-full text-center"
                                          x-text="replyFile.name.length > 10 ? replyFile.name.substring(0,10) + '...' : replyFile.name">
                                    </span>
                                </div>
                            </template>

                            <button @click="removeReplyPreview" 
                                    class="absolute -top-1 -right-1 bg-red-500 text-white rounded-full w-5 h-5 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Send Button -->
                <button type="submit" 
                        :disabled="!replyMessage.trim() && !replyFile" 
                        :class="(!replyMessage.trim() && !replyFile) ? 'opacity-50 cursor-not-allowed' : 'hover:bg-orange-600'"
                        class="w-10 h-10 bg-orange-500 text-white rounded-full flex items-center justify-center">

                    <!-- PAPER AIRPLANE ICON -->
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2z" />
                    </svg>

                </button>

            </form>
        </div>

        </div>
    </div>

    <!-- Toast Notification -->
    <div class="fixed bottom-4 right-4 z-50 space-y-2" 
         x-data="{ toasts: [] }"
         x-on:toast.window="
             toasts.push({ 
                 id: Date.now(), 
                 message: $event.detail.message, 
                 type: $event.detail.type 
             });
             setTimeout(() => { toasts.shift(); }, 3000);
         ">
        <template x-for="toast in toasts" :key="toast.id">
            <div :class="{
                'bg-green-600': toast.type === 'success',
                'bg-red-600': toast.type === 'error',
                'bg-yellow-500': toast.type === 'warning',
                'bg-blue-500': toast.type === 'info'
            }" 
                 class="text-white px-4 py-3 rounded-lg shadow-lg min-w-64 transform transition-all"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="translate-y-2 opacity-0"
                 x-transition:enter-end="translate-y-0 opacity-100">
                <div class="flex items-center gap-3">
                    <i :class="{
                        'fas fa-check-circle': toast.type === 'success',
                        'fas fa-times-circle': toast.type === 'error',
                        'fas fa-exclamation-triangle': toast.type === 'warning',
                        'fas fa-info-circle': toast.type === 'info'
                    }"></i>
                    <span x-text="toast.message"></span>
                </div>
            </div>
        </template>
    </div>
</div>

<!-- Alpine.js Component Script -->
<script>
function messageManager() {
    return {
        // Data
        users: [],
        conversations: [],
        messages: [],
        attachmentBaseUrl: '/storage/serve-attachment/',
        selectedConversationId: null,
        selectedConversation: null,
        selectedUserId: '',
        newMessage: '',
        replyMessage: '',
        broadcastMessage: '',
        
        // File handling
        newFile: null,
        newPreviewUrl: null,
        replyFile: null,
        replyPreviewUrl: null,
        broadcastFile: null,
        broadcastPreviewUrl: null,
        
        // UI state
        showNewMessage: false,
        isLoading: false,
        editingMessageId: null,
        editMessageText: '',
        deletingMessageId: null,
        
        fixUrlQuick(attachment) {
            if (!attachment) return '';
            const filename = attachment.includes('/') ? attachment.split('/').pop() : attachment;
            return this.attachmentBaseUrl + filename;
        },

        // Initialize
        async init() {
            await this.loadUsers();
            await this.loadConversations();
            this.setupAutoRefresh();
        },
        
        // Load all users for new message
        async loadUsers() {
            try {
                console.log('Loading users...');
                
                const url = '/admin/messages/users?' + new Date().getTime();
                
                const response = await fetch(url, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'include'
                });
                
                console.log('Response status:', response.status);
                
                // Cek jika response bukan JSON
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    const text = await response.text();
                    console.error('Non-JSON response:', text.substring(0, 200));
                    
                    // Coba parse sebagai JSON meski content-type salah
                    try {
                        const data = JSON.parse(text);
                        this.handleUserData(data);
                    } catch {
                        console.error('Could not parse response as JSON');
                        this.users = [];
                    }
                    return;
                }
                
                const data = await response.json();
                this.handleUserData(data);
                
            } catch (error) {
                console.error('Error loading users:', error);
                this.users = [];
            }
        },

        handleUserData(data) {
            console.log('=== 🎯 handleUserData START ===');
            console.log('📦 Full API response:', data);
            
            if (data.success) {
                const adminLocationId = data.debug?.admin_location_id || 1;
                
                // ✅ FILTER: Hanya tampilkan user dengan location_id yang sama dengan admin
                this.users = (data.users || []).filter(user => {
                    // User harus punya location_id yang matching
                    const isValidLocation = user.location_id === adminLocationId;
                    
                    if (!isValidLocation) {
                        console.log(`❌ User ${user.id} (${user.name}) - location_id: ${user.location_id} ≠ ${adminLocationId} (filtered out)`);
                    } else {
                        console.log(`✅ User ${user.id} (${user.name}) - location_id: ${user.location_id} = ${adminLocationId} (valid)`);
                    }
                    
                    return isValidLocation;
                });
                
                console.log(`✅ Filtered: ${this.users.length} valid users from ${data.users.length} total`);
                console.log('Valid users for dropdown:', this.users.map(u => `${u.id}: ${u.name} (loc: ${u.location_id})`));
                
                if (this.users.length === 0) {
                    console.warn('⚠️ WARNING: No valid users after filtering! Check if users have correct location_id.');
                }
                
                console.log('=== 🎯 handleUserData END ===');
            } else {
                console.error('❌ API returned success: false', data.message);
                this.users = [];
            }
        },
        
        // Load conversation history
        async loadConversations() {
            try {
                const response = await fetch('/admin/messages/conversations');
                const data = await response.json();
                if (data.success) {
                    this.conversations = data.conversations;
                }
            } catch (error) {
                console.error('Error loading conversations:', error);
            }
        },

        // Load messages for selected conversation
        async loadMessages(userId, options = {}) {
            const { force = false, skipGuard = false } = options;

            // 🎯 GUARD: Skip jika sudah loading ATAU sama user TAPI hanya jika tidak force/skipGuard
            if (!skipGuard && !force) {
                if (this.isLoadingMessages) {
                    console.log('⏸️  Skipping load - already loading');
                    return;
                }

                // 🆕 PERBAIKAN: Cek jika sama user TAPI messages masih kosong
                if (this.currentLoadingUserId === userId && this.messages.length > 0) {
                    console.log('⏸️  Already loaded, skipping');
                    return;
                }
            }

            try {
                console.log(`📨 Loading messages for user ${userId}...`);

                this.isLoadingMessages = true;
                this.currentLoadingUserId = userId;

                const response = await fetch(`/admin/messages/conversation/${userId}`);
                const data = await response.json();
                
                if (data.success) {
                    console.log('🔍 DEBUG - First message with attachment:');
                    const msgWithAttachment = data.messages?.find(m => m.attachment);
                    if (msgWithAttachment) {
                        console.log('Attachment raw:', msgWithAttachment.attachment);
                        console.log('Type:', typeof msgWithAttachment.attachment);
                        console.log('Fixed URL:', this.getAttachmentUrl(msgWithAttachment.attachment));
                    }

                    // Process messages dengan getAttachmentUrl
                    const processedMessages = (data.messages || []).map((msg, index) => {
                        const processedMsg = { ...msg };

                        processedMsg.image_loaded = false;
                        processedMsg.image_error = false;

                        if (processedMsg.attachment) {
                            console.log(`\n📊 Message ${index + 1} attachment analysis:`);
                            console.log('  Raw:', processedMsg.attachment);
                            console.log('  Filename:', processedMsg.attachment.split('/').pop());

                            processedMsg.original_attachment = processedMsg.attachment;
                            processedMsg.attachment = this.getAttachmentUrl(processedMsg.attachment);

                            const imagePattern = /\.(jpg|jpeg|png|gif|webp|bmp|svg)$/i;
                            processedMsg.is_image = imagePattern.test(processedMsg.attachment);

                            console.log('  Final URL:', processedMsg.attachment);
                            console.log('  Is image:', processedMsg.is_image);
                        } else {
                            processedMsg.is_image = false;
                        }

                        return processedMsg;
                    });

                    this.messages = processedMessages;
                    console.log(`✅ Successfully loaded ${this.messages.length} messages`);

                    this.$nextTick(() => this.scrollToBottom());
                }
            } catch (error) {
                console.error('❌ Error loading messages:', error);
                this.messages = [];
            } finally {
                this.isLoadingMessages = false;
            }
        },

        setupImageHandlers() {
            // Global image error handler
            document.addEventListener('error', (e) => {
                if (e.target.tagName === 'IMG' && e.target.dataset.messageId) {
                    const messageId = parseInt(e.target.dataset.messageId);
                    const msg = this.messages.find(m => m.id === messageId);
                    if (msg) {
                        console.log(`❌ Image error for message ${messageId}:`, e.target.src);
                        msg.image_error = true;
                        msg.image_loaded = false;
                    }
                }
            }, true);
        },

        // Update image state safely - NEW FUNCTION
        updateImageState(messageId, state) {
            const msgIndex = this.messages.findIndex(m => m.id === messageId);
            if (msgIndex !== -1) {
                // 🎯 Create new object untuk reactivity
                const updatedMsg = { ...this.messages[msgIndex] };
                updatedMsg.image_loaded = state === 'loaded';
                updatedMsg.image_error = state === 'error';

                // Update array dengan cara reactive
                this.messages = [
                    ...this.messages.slice(0, msgIndex),
                    updatedMsg,
                    ...this.messages.slice(msgIndex + 1)
                ];
            }
        },
        
        getAttachmentUrl(attachment) {
            if (!attachment || typeof attachment !== 'string') {
                console.log('⚠️ Invalid attachment:', attachment);
                return '';
            }

            console.log('🔍 Input:', attachment);

            // 1. EKSTRAK FILENAME DARI SEMUA FORMAT
            let filename = '';

            if (attachment.includes('/')) {
                // Ambil bagian terakhir dari path
                const parts = attachment.split('/');
                filename = parts[parts.length - 1];
            } else {
                filename = attachment;
            }

            // Bersihkan query parameters
            filename = filename.split('?')[0].split('#')[0];

            console.log('📝 Pure filename:', filename);

            // 2. TENTUKAN BASE URL BERDASARKAN FILENAME PATTERN
            let baseUrl = '';

            // 🎯 POLA 1: "1768384320_astrobot.jpeg" (timestamp_nama)
            // → Ini dari user biasa, pakai /serve-attachment/
            if (/^\d{10,}_.+\.(jpg|jpeg|png|gif|webp)$/i.test(filename)) {
                console.log('✅ Pattern 1: Timestamp_filename (User biasa)');
                baseUrl = 'https://my.urbanoffice.co.id/serve-attachment/';
            }
            // 🎯 POLA 2: "message_1768447667_69685eb3acaba.jpeg" (message_timestamp_random)
            // → Ini dari admin messages, pakai /serve-attachment/
            else if (filename.startsWith('message_') && filename.includes('_')) {
                console.log('✅ Pattern 2: Message_timestamp_random (Admin messages)');
                baseUrl = 'https://my.urbanoffice.co.id/serve-attachment/';
            }
            // 🎯 POLA 3: Format lain → Coba dari mailsData pattern
            else {
                console.log('✅ Pattern 3: Default (Mails/Transaksi system)');
                baseUrl = 'https://my.urbanoffice.co.id/message-attachments/';
            }

            const finalUrl = baseUrl + filename;
            console.log('✅ Final URL:', finalUrl);

            // 3. TEST URL (debug only)
            if (console) {
                const testImg = new Image();
                testImg.onload = () => console.log('🟢 URL should work');
                testImg.onerror = () => console.log('🔴 URL might fail');
                testImg.src = finalUrl;
            }

            return finalUrl;
        },

        fixAttachmentUrl(attachmentPath) {
            if (!attachmentPath) return '';

            console.log('🔍 Original attachment from DB:', attachmentPath);

            // Jika sudah URL lengkap dengan storage path yang salah, kita perlu fix
            if (attachmentPath.includes('storage/message-attachments')) {
                console.log('🔄 Detected wrong storage URL, fixing...');

                // Extract filename dari URL
                const urlParts = attachmentPath.split('/');
                const filename = urlParts[urlParts.length - 1];

                // Generate URL yang benar
                const correctBaseUrl = 'https://my.urbanoffice.co.id/serve-attachment/';
                const fixedUrl = correctBaseUrl + filename;

                console.log('✅ Converted to correct URL:', fixedUrl);
                return fixedUrl;
            }

            // 🆕 FORMAT BARU: "message_timestamp_random.jpg"
            if (attachmentPath.startsWith('message_')) {
                console.log('🆕 Detected new filename format');
                const correctBaseUrl = 'https://my.urbanoffice.co.id/serve-attachment/';
                return correctBaseUrl + attachmentPath;
            }

            // Jika sudah URL serve-attachment, return as-is
            if (attachmentPath.includes('serve-attachment')) {
                return attachmentPath;
            }

            // Default: tambahkan base URL
            const baseUrl = 'https://my.urbanoffice.co.id/serve-attachment/';
            return baseUrl + attachmentPath;
        },

        handleImageError(msg) {
            console.error('❌ Image failed to load:', msg.attachment);
            msg.image_error = true;
            msg.image_loaded = false;

            // Optional: Coba alternative URL
            if (msg.original_attachment) {
                console.log('🔄 Original path:', msg.original_attachment);

                // Coba URL alternatif jika perlu
                const altUrl = this.getAlternativeUrl(msg.original_attachment);
                if (altUrl && altUrl !== msg.attachment) {
                    console.log('🔄 Trying alternative URL:', altUrl);

                    // Tunggu 500ms lalu coba load lagi dengan URL alternatif
                    setTimeout(() => {
                        msg.attachment = altUrl;
                        msg.image_error = false;
                        msg.image_loaded = false;
                    }, 500);
                }
            }
        },

        getAlternativeUrl(originalPath) {
            if (!originalPath) return '';

            // Extract filename
            const filename = originalPath.includes('/')
                ? originalPath.split('/').pop()
                : originalPath;

            // Coba beberapa kemungkinan base URL
            const baseUrls = [
                '/storage/serve-attachment/',
                'https://my.urbanoffice.co.id/storage/serve-attachment/',
                '/storage/serve-attachment/',
                '/public/storage/serve-attachment/'
            ];

            // Return URL pertama yang mungkin benar
            for (const baseUrl of baseUrls) {
                const testUrl = baseUrl + filename;
                console.log('🧪 Testing URL:', testUrl);
                return testUrl; // Kembalikan untuk testing
            }

            return '';
        },

        previewImage(url) {
            if (!url) {
                this.dispatchToast('Tidak ada gambar untuk dipreview', 'warning');
                return;
            }

            console.log('🖼️ Previewing image:', url);

            // Buat modal untuk preview
            const modal = document.createElement('div');
            modal.className = 'fixed inset-0 bg-black/80 z-50 flex items-center justify-center p-4';
            modal.innerHTML = `
                <div class="relative max-w-4xl max-h-[90vh]">
                    <button class="absolute -top-10 right-0 text-white hover:text-gray-300">
                        <i class="fas fa-times text-2xl"></i>
                    </button>
                    <img src="${url}"
                         alt="Preview"
                         class="max-w-full max-h-[80vh] object-contain"
                         onerror="this.onerror=null; this.src='data:image/svg+xml,<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"400\" height=\"300\" viewBox=\"0 0 400 300\"><rect width=\"400\" height=\"300\" fill=\"%23f3f4f6\"/><text x=\"50%\" y=\"50%\" text-anchor=\"middle\" dy=\".3em\" font-family=\"Arial\" font-size=\"16\" fill=\"%239ca3af\">Gambar tidak dapat dimuat</text></svg>'">
                </div>
            `;

            // Tambahkan ke body
            document.body.appendChild(modal);

            // Close modal saat klik
            modal.addEventListener('click', (e) => {
                if (e.target === modal || e.target.closest('button')) {
                    document.body.removeChild(modal);
                }
            });

            // Close dengan ESC key
            const closeModal = (e) => {
                if (e.key === 'Escape') {
                    document.body.removeChild(modal);
                    document.removeEventListener('keydown', closeModal);
                }
            };
            document.addEventListener('keydown', closeModal);
        },

        // Select conversation
        async selectConversation(userId) {
            console.log('🎯 selectConversation called with userId:', userId);
            
            this.selectedConversationId = userId;
            this.selectedUserId = userId; // ✅ Update dropdown juga
            this.showNewMessage = false;  // ✅ Tutup form "Percakapan Baru"
            
            console.log('✅ AFTER update - selectedUserId:', this.selectedUserId);
            
            const conversation = this.conversations.find(c => c.user_id === userId);
            this.selectedConversation = conversation || null;
            
            if (this.selectedConversation) {
                await this.loadMessages(userId);
                this.scrollToBottom();
            }
        },

        
        // Send new message
        async sendNewMessage() {
            console.log('📤 sendNewMessage called');
            console.log('📝 selectedUserId:', this.selectedUserId);
            console.log('📝 newMessage:', this.newMessage);
            
            if (!this.selectedUserId || !this.newMessage.trim()) {
                console.error('❌ Validation failed!');
                console.error('selectedUserId:', this.selectedUserId);
                console.error('newMessage:', this.newMessage);
                return;
            }
            
            this.isLoading = true;
            const formData = new FormData();
            formData.append('message', this.newMessage.trim());
            if (this.newFile) {
                formData.append('attachment', this.newFile);
            }
            
            const sendUrl = `/admin/messages/send/${this.selectedUserId}`;
            console.log('🌐 Sending to URL:', sendUrl);
            
            try {
                const response = await fetch(sendUrl, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });
                
                console.log('📡 Response status:', response.status);
                
                const data = await response.json();
                console.log('📦 Response data:', data);
                
                if (data.success) {
                    this.newMessage = '';
                    this.removeNewPreview();
                    this.selectedUserId = '';
                    this.showNewMessage = false;
                    
                    // Reload conversations and messages
                    await this.loadConversations();
                    if (this.selectedConversationId === parseInt(this.selectedUserId)) {
                        await this.loadMessages(this.selectedUserId);
                    }
                    
                    this.dispatchToast('Pesan terkirim!', 'success');
                } else {
                    console.error('❌ Send failed:', data.message);
                    this.dispatchToast('Gagal mengirim pesan: ' + data.message, 'error');
                }
            } catch (error) {
                console.error('❌ Error sending message:', error);
                this.dispatchToast('Gagal mengirim pesan', 'error');
            }
            
            this.isLoading = false;
        },
        
        // Send reply
        async sendReply() {
            console.log('💬 sendReply called');
            console.log('📝 selectedConversationId:', this.selectedConversationId);
            console.log('📝 replyMessage:', this.replyMessage);
            
            if ((!this.replyMessage.trim() && !this.replyFile) || !this.selectedConversationId) {
                console.error('❌ Reply validation failed!');
                return;
            }
            
            // 🎯 1. SIMPAN DATA SEBELUM DIKIRIM
            const messageText = this.replyMessage.trim();
            const attachmentFile = this.replyFile;
            const previewUrl = this.replyPreviewUrl;

            // 🎯 2. OPTIMISTIC UPDATE: Tampilkan pesan langsung di UI
            const tempMessage = {
                id: 'temp_' + Date.now(),
                message: messageText,
                is_sender: true,
                created_at: new Date().toISOString(),
                time_ago: 'Mengirim...',
                attachment: previewUrl,
                attachment_name: attachmentFile?.name,
                attachment_type: attachmentFile ? this.resolveAttachmentType(attachmentFile.type) : null, // ← BARU
                attachment_icon: attachmentFile ? this.getFilePreviewIcon(attachmentFile) : null,          // ← BARU
                is_image: attachmentFile?.type?.startsWith('image/') || false,
                image_loaded: !!previewUrl,
                image_error: false,
                is_sending: true
            };

            // Tambahkan ke messages array
            this.messages = [...this.messages, tempMessage];

            // 🎯 3. CLEAR INPUT SETELAH TAMPIL DI UI
            this.replyMessage = '';
            this.replyFile = null;
            this.replyPreviewUrl = null;

            // Scroll ke bawah untuk lihat pesan baru
            this.scrollToBottom();

            // 🎯 4. KIRIM KE SERVER (background process)
            const formData = new FormData();
            formData.append('message', messageText);
            if (attachmentFile) {
                formData.append('attachment', attachmentFile);
            }
            
            const replyUrl = `/admin/messages/send/${this.selectedConversationId}`;
            
            try {
                const response = await fetch(replyUrl, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });
                
                const data = await response.json();
                console.log('📦 Reply response data:', data);
                
                if (data.success) {
                // 🎯 5. UPDATE DENGAN DATA ASLI DARI SERVER
                this.updateTempMessage(tempMessage.id, data.data);

                // 🆕 FORCE REFRESH MESSAGES UNTUK DAPATKAN DATA TERBARU
                setTimeout(async () => {
                    await this.loadMessages(this.selectedConversationId, {
                        force: true,
                        skipGuard: true
                    });
                }, 500);

                // Refresh conversations list
                await this.refreshConversationsQuick();

                this.dispatchToast('Pesan terkirim!', 'success');
            } else {
                    // 🎯 6. JIKA GAGAL, TANDAI PESAN SEBAGAI GAGAL
                    this.markMessageAsFailed(tempMessage.id, data.message);
                    this.dispatchToast('Gagal mengirim pesan: ' + data.message, 'error');
                }
            } catch (error) {
                console.error('❌ Error sending reply:', error);
                // 🎯 7. JIKA ERROR, TANDAI PESAN SEBAGAI GAGAL
                this.markMessageAsFailed(tempMessage.id, 'Network error');
                this.dispatchToast('Gagal mengirim pesan', 'error');
            }
        },
        
        updateTempMessage(tempId, serverData) {
            const messageIndex = this.messages.findIndex(m => m.id === tempId);
            if (messageIndex !== -1) {
                const updatedMessages = [...this.messages];

                console.log('🔍 updateTempMessage - Server data:', {
                    id: serverData.id,
                    attachment: serverData.attachment,
                    type: typeof serverData.attachment,
                    filename: serverData.attachment?.split('/').pop()
                });

                // Process attachment URL
                let attachmentUrl = null;
                if (serverData.attachment) {
                    attachmentUrl = this.getAttachmentUrl(serverData.attachment);
                    console.log('✅ Processed attachment URL:', attachmentUrl);

                    // Test the URL immediately
                    const testImage = new Image();
                    testImage.onload = () => console.log('🟢 URL works!', attachmentUrl);
                    testImage.onerror = () => console.log('🔴 URL fails!', attachmentUrl);
                    testImage.src = attachmentUrl;
                }

                updatedMessages[messageIndex] = {
                    id: serverData.id || tempId,
                    message: serverData.message,
                    is_sender: true,
                    created_at: serverData.created_at || new Date().toISOString(),
                    time_ago: 'Baru saja',
                    attachment: attachmentUrl,
                    attachment_name: serverData.attachment_name,
                    is_image: serverData.attachment ? /\.(jpg|jpeg|png|gif|webp|bmp|svg)$/i.test(serverData.attachment) : false,
                    image_loaded: false,
                    image_error: false,
                    original_attachment: serverData.attachment,
                    is_sending: false
                };

                this.messages = updatedMessages;
                console.log('✅ Message updated with server data');
            }
        },

        markMessageAsFailed(tempId, errorMessage) {
            const messageIndex = this.messages.findIndex(m => m.id === tempId);
            if (messageIndex !== -1) {
                const updatedMessages = [...this.messages];
                updatedMessages[messageIndex] = {
                    ...updatedMessages[messageIndex],
                    is_sending: false,
                    is_failed: true,
                    fail_reason: errorMessage || 'Gagal mengirim'
                };
                this.messages = updatedMessages;
            }
        },

        async refreshConversationsQuick() {
            try {
                const response = await fetch('/admin/messages/conversations');
                const data = await response.json();
                if (data.success) {
                    this.conversations = data.conversations;
                }
            } catch (error) {
                console.error('Error refreshing conversations:', error);
            }
        },

        // Send broadcast
        async sendBroadcast() {
            if (!this.broadcastMessage.trim()) {
                this.dispatchToast('Tulis pesan broadcast terlebih dahulu', 'warning');
                return;
            }
            
            if (!confirm(`Broadcast pesan ke ${this.users.length} user?`)) return;
            
            const formData = new FormData();
            formData.append('message', this.broadcastMessage.trim());
            if (this.broadcastFile) {
                formData.append('attachment', this.broadcastFile);
            }
            
            try {
                const response = await fetch('/admin/messages/broadcast', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });
                
                const data = await response.json();
                if (data.success) {
                    this.broadcastMessage = '';
                    this.removeBroadcastPreview();
                    this.dispatchToast(`Broadcast berhasil dikirim ke ${data.data.user_count} user`, 'success');
                    await this.loadConversations();
                }
            } catch (error) {
                console.error('Error broadcasting:', error);
                this.dispatchToast('Gagal melakukan broadcast', 'error');
            }
        },

        // Edit message functions
        startEditMessage(msg) {
            // Cek apakah pesan bisa diedit (hanya sender, max 15 menit)
            if (!msg.is_sender) {
                this.dispatchToast('Hanya pesan yang Anda kirim yang bisa diedit', 'warning');
                return;
            }
            
            // Cek waktu (15 menit limit)
            const messageTime = new Date(msg.created_at);
            const now = new Date();
            const minutesDiff = (now - messageTime) / (1000 * 60);
            
            if (minutesDiff > 15) {
                this.dispatchToast('Pesan hanya bisa diedit dalam 15 menit setelah dikirim', 'warning');
                return;
            }
            
            this.editingMessageId = msg.id;
            // Hapus "(edited)" jika ada
            this.editMessageText = msg.message.replace(/\s*\(edited\)\s*$/, '');
        },

        cancelEdit() {
            this.editingMessageId = null;
            this.editMessageText = '';
        },

        async saveEditMessage() {
            if (!this.editingMessageId || !this.editMessageText.trim()) return;
            
            try {
                const response = await fetch(`/admin/messages/${this.editingMessageId}/update`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        message: this.editMessageText.trim()
                    })
                });
                
                const data = await response.json();
                if (data.success) {
                    // Update message di local array
                    const messageIndex = this.messages.findIndex(m => m.id === this.editingMessageId);
                    if (messageIndex !== -1) {
                        this.messages[messageIndex].message = data.data.message;
                        this.messages[messageIndex].updated_at = data.data.updated_at;
                        this.messages[messageIndex].is_edited = true;
                    }
                    
                    this.cancelEdit();
                    this.dispatchToast('Pesan berhasil diupdate!', 'success');
                } else {
                    this.dispatchToast('Gagal mengupdate pesan: ' + data.message, 'error');
                }
            } catch (error) {
                console.error('Error updating message:', error);
                this.dispatchToast('Gagal mengupdate pesan', 'error');
            }
        },

        async deleteMessage(messageId) {
            if (!confirm('Apakah Anda yakin ingin menghapus pesan ini?\n\nPesan yang dihapus tidak dapat dikembalikan.')) return;
            
            try {
                const response = await fetch(`/admin/messages/${messageId}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });
                
                const data = await response.json();
                if (data.success) {
                    // Hapus message dari local array
                    this.messages = this.messages.filter(m => m.id !== messageId);
                    this.dispatchToast('Pesan berhasil dihapus!', 'success');
                } else {
                    this.dispatchToast('Gagal menghapus pesan: ' + data.message, 'error');
                }
            } catch (error) {
                console.error('Error deleting message:', error);
                this.dispatchToast('Gagal menghapus pesan', 'error');
            }
        },
        
        // File preview functions
        previewNewAttachment(event) {
            this.handleFilePreview(event, 'new');
        },
        
        previewReplyAttachment(event) {
            this.handleFilePreview(event, 'reply');
        },
        
        previewBroadcastAttachment(event) {
            this.handleFilePreview(event, 'broadcast');
        },
        
        handleFilePreview(event, type) {
            const file = event.target.files[0];
            if (!file) return;

            // Validasi MIME type
            const allowedMimes = [
                'image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'image/webp',
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.ms-excel',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ];

            if (!allowedMimes.includes(file.type)) {
                this.dispatchToast('Format file tidak didukung. Gunakan: JPG, PNG, PDF, DOC, DOCX, XLS, XLSX', 'warning');
                event.target.value = ''; // Reset input
                return;
            }

            // Validasi ukuran — max 5MB
            const maxSize = 5 * 1024 * 1024;
            if (file.size > maxSize) {
                this.dispatchToast('Ukuran file maksimal 5MB', 'warning');
                event.target.value = ''; // Reset input
                return;
            }

            // Set file dan preview URL (hanya untuk image)
            const isImage = file.type.startsWith('image/');
            const previewUrl = isImage ? URL.createObjectURL(file) : null;

            if (type === 'new') {
                this.newFile = file;
                this.newPreviewUrl = previewUrl;
            } else if (type === 'reply') {
                this.replyFile = file;
                this.replyPreviewUrl = previewUrl;
            } else if (type === 'broadcast') {
                this.broadcastFile = file;
                this.broadcastPreviewUrl = previewUrl;
            }
        },

        // Helper: icon class berdasarkan tipe file
        getFilePreviewIcon(file) {
            if (!file) return 'fas fa-file text-gray-500';
            if (file.type === 'application/pdf') return 'fas fa-file-pdf text-red-500';
            if (file.type.includes('word') || file.type.includes('msword')) return 'fas fa-file-word text-blue-500';
            if (file.type.includes('excel') || file.type.includes('spreadsheet')) return 'fas fa-file-excel text-emerald-500';
            if (file.type.startsWith('image/')) return 'fas fa-image text-green-500';
            return 'fas fa-file text-gray-500';
        },

        // Helper: background color berdasarkan tipe file
        getFilePreviewBg(file) {
            if (!file) return 'bg-gray-100';
            if (file.type === 'application/pdf') return 'bg-red-50';
            if (file.type.includes('word') || file.type.includes('msword')) return 'bg-blue-50';
            if (file.type.includes('excel') || file.type.includes('spreadsheet')) return 'bg-emerald-50';
            if (file.type.startsWith('image/')) return 'bg-green-50';
            return 'bg-gray-100';
        },

        // Mirror dari Message::resolveAttachmentType() di PHP
        resolveAttachmentType(mimeType) {
            if (!mimeType) return null;
            if (mimeType.startsWith('image/')) return 'image';
            if (mimeType === 'application/pdf') return 'pdf';
            if (mimeType.includes('word') || mimeType.includes('msword')) return 'word';
            if (mimeType.includes('excel') || mimeType.includes('spreadsheet')) return 'excel';
            return null;
        },
        
        removeNewPreview() {
            this.newPreviewUrl = null;
            this.newFile = null;
        },
        
        removeReplyPreview() {
            this.replyPreviewUrl = null;
            this.replyFile = null;
        },
        
        removeBroadcastPreview() {
            this.broadcastPreviewUrl = null;
            this.broadcastFile = null;
        },
        
        // Helper functions
        getRoleColor(role) {
            if (!role) return 'secondary';
            
            const colors = {
                'customer': 'info',
                'mitra': 'success',
                'admin': 'warning',
                'superadmin': 'danger'
            };
            return colors[role] || 'secondary';
        },
        
        scrollToBottom() {
            this.$nextTick(() => {
                const container = document.getElementById('messagesContainer');
                if (container) {
                    container.scrollTop = container.scrollHeight;
                }
            });
        },
        
        setupAutoRefresh() {
            // Auto refresh conversations every 30 seconds
            setInterval(async () => {
                if (this.selectedConversationId) {
                    await this.loadConversations();
                    await this.loadMessages(this.selectedConversationId);
                }
            }, 30000);
        },

        // Toast notification
        dispatchToast(message, type = 'info') {
            window.dispatchEvent(new CustomEvent('toast', {
                detail: { message, type }
            }));
        }
    }
}
</script>

<style>
[x-cloak] { 
    display: none !important; 
}
.custom-scrollbar {
    scrollbar-width: thin;
    scrollbar-color: #cbd5e0 #f7fafc;
}
.custom-scrollbar::-webkit-scrollbar {
    width: 6px;
}
.custom-scrollbar::-webkit-scrollbar-track {
    background: #f7fafc;
    border-radius: 3px;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background: #cbd5e0;
    border-radius: 3px;
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
    background: #a0aec0;
}
/* Animasi untuk message bubble */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}
.message-item {
    animation: fadeIn 0.3s ease-out;
}
/* WhatsApp Colors */
.bg-whatsapp-green {
    background-color: #e77000ff;
}
.bg-whatsapp-bg {
    background-color: #ECE5DD;
}
.bg-whatsapp-sender {
    background-color: #ffbf77ff;
}

/* WhatsApp Message Bubbles */
.rounded-tr-none {
    border-top-right-radius: 0px !important;
}
.rounded-tl-none {
    border-top-left-radius: 0px !important;
}

/* Custom Scrollbar */
.custom-scrollbar::-webkit-scrollbar {
    width: 6px;
}
.custom-scrollbar::-webkit-scrollbar-track {
    background: #f1f1f1;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background: #c1c1c1;
    border-radius: 3px;
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
    background: #a8a8a8;
}

/* Mobile Responsive */
@media (max-width: 768px) {
    .max-w-\[70\%\] {
        max-width: 85% !important;
    }
}
</style>
@endsection
