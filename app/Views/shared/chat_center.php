<?php
/**
 * Shared Multi-Party B2B Chat & Messaging Center
 * Usable by Admin, Corporate Buyer, and Mitra Vendor
 */
$currentUserRole = session('role') ?? 'customer';
$currentUserId   = (int)session('user_id');
$currentCompany  = session('company_name') ?? 'Perusahaan';
$rawGetKey       = (string)($_GET['key'] ?? '');
$initialPinnedOrderId = !empty($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
if (!$initialPinnedOrderId && str_starts_with($rawGetKey, 'order_')) {
    $initialPinnedOrderId = (int)str_replace('order_', '', $rawGetKey);
}
$activeKey       = $rawGetKey !== '' ? $rawGetKey : ($initialPinnedOrderId > 0 ? ('order_' . $initialPinnedOrderId) : ($threads[0]['key'] ?? ''));
if (!empty($activeKey) && str_starts_with((string)$activeKey, 'order_')) {
    $activeKey = (new \App\Models\OrderMessageModel())->resolveUnifiedKey((string)$activeKey);
}

// Find active thread
$activeThread = null;
foreach ($threads as $t) {
    if ($t['key'] === $activeKey) {
        $activeThread = $t;
        break;
    }
}
if (!$activeThread && !empty($threads)) {
    $activeThread = $threads[0];
    $activeKey = $activeThread['key'];
}
?>

<div class="space-y-4">
    <!-- Top Bar Navigation & Actions -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/90 shadow-2xs">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mb-0.5">
                <span class="material-symbols-outlined text-[16px] text-purple-600">forum</span>
                <span class="font-bold text-slate-700">Komunikasi & Kolaborasi B2B</span>
                <span>•</span>
                <span class="text-slate-500"><?= esc($currentCompany) ?></span>
            </div>
            <h1 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight">
                <?= $currentUserRole === 'admin' ? 'Monitoring Live Chat Transaksi (Read-Only)' : 'Live Chat Langsung Pembelian B2B' ?>
            </h1>
            <?php if ($currentUserRole === 'customer'): ?>
                <p class="text-xs text-slate-500">Komunikasi langsung dengan Mitra Supplier terkait produk &amp; pesanan PO (kontak pribadi &amp; link eksternal dilindungi filter anti-bypass). Untuk bantuan atau komplain ke AkuAda, gunakan <strong>Pusat Bantuan &amp; Tiket</strong>.</p>
            <?php elseif ($currentUserRole === 'vendor'): ?>
                <p class="text-xs text-slate-500">Jawab langsung pertanyaan produk &amp; koordinasi pesanan PO bersama Corporate Buyer (kontak pribadi &amp; link eksternal dilindungi filter anti-bypass). Untuk bantuan pencairan/akun ke AkuAda, gunakan <strong>Pusat Bantuan &amp; Tiket</strong>.</p>
            <?php else: ?>
                <p class="text-xs text-slate-500">AkuAda hanya memonitoring percakapan transaksi Buyer &harr; Vendor secara pasif (read-only) &amp; mengawasi pelanggaran anti-bypass. Komunikasi resmi dengan pengguna dilakukan melalui <strong>Tiket Bantuan &amp; Resolusi</strong>.</p>
            <?php endif; ?>
        </div>
        <div class="flex items-center gap-2 w-full sm:w-auto">
            <?php
                $helpCenterRoute = $currentUserRole === 'admin'
                    ? base_url('admin/support-tickets')
                    : ($currentUserRole === 'vendor' ? base_url('vendor/help-center') : base_url('customer/help-center'));
                $helpCenterLabel = $currentUserRole === 'admin' ? 'Kelola Tiket Bantuan' : 'Pusat Bantuan & Tiket AkuAda';
            ?>
            <a href="<?= $helpCenterRoute ?>" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-gradient-to-r from-purple-700 to-indigo-700 hover:from-purple-800 hover:to-indigo-800 text-white font-bold text-xs transition shadow-md shadow-purple-600/20 flex items-center justify-center gap-1.5 flex-shrink-0">
                <span class="material-symbols-outlined text-[18px]">support_agent</span>
                <span><?= $helpCenterLabel ?></span>
            </a>
        </div>
    </div>

    <!-- Main Dual-Pane Chat Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch min-h-[640px]">
        
        <!-- LEFT PANE: Conversation & Contact List (4 cols on desktop) -->
        <div class="lg:col-span-4 bg-white rounded-3xl border border-slate-200 shadow-sm flex flex-col h-[700px] overflow-hidden">
            <!-- Search & Filters -->
            <div class="p-4 border-b border-slate-100 space-y-3 bg-slate-50/60">
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3 top-2.5 text-slate-400 text-[18px]">search</span>
                    <input type="text" id="chatSearchInput" onkeyup="filterConversationList()" placeholder="Cari kontak perusahaan / supplier..." class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-200 focus:border-purple-600 focus:ring-2 focus:ring-purple-100 bg-white">
                </div>

                <!-- Filter Tabs -->
                <div class="flex items-center gap-1 overflow-x-auto text-[11px] pb-1 scrollbar-none">
                    <button type="button" onclick="filterCategory('all', this)" class="cat-pill active px-2.5 py-1 rounded-lg font-bold bg-purple-700 text-white whitespace-nowrap">Semua</button>
                    <button type="button" onclick="filterCategory('unread', this)" class="cat-pill px-2.5 py-1 rounded-lg font-semibold bg-white text-slate-600 border border-slate-200 hover:bg-slate-100 whitespace-nowrap">Belum Dibaca</button>
                </div>
            </div>

            <!-- Conversation Items List -->
            <div id="conversationItemsList" class="flex-1 overflow-y-auto divide-y divide-slate-100 p-2 space-y-1">
                <?php if (empty($threads)): ?>
                    <div class="p-8 text-center space-y-2.5">
                        <span class="material-symbols-outlined text-[32px] text-slate-300">chat_bubble_outline</span>
                        <?php if ($currentUserRole === 'customer'): ?>
                            <p class="text-xs text-slate-500 leading-relaxed">Belum ada percakapan dengan Penjual. Buka halaman produk lalu klik <strong>Chat Penjual</strong>, atau buat pesanan PO untuk mulai berdiskusi langsung.</p>
                            <a href="<?= base_url('products') ?>" class="inline-block text-purple-700 font-bold text-xs hover:underline">Jelajahi Katalog Produk &rarr;</a>
                        <?php elseif ($currentUserRole === 'vendor'): ?>
                            <p class="text-xs text-slate-500 leading-relaxed">Belum ada pertanyaan produk atau diskusi PO dari Pembeli B2B.</p>
                        <?php else: ?>
                            <p class="text-xs text-slate-500 leading-relaxed">Belum ada percakapan Buyer &harr; Vendor yang tercatat untuk dimonitoring.</p>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <?php foreach ($threads as $t): 
                        $isSelected = ($t['key'] === $activeKey);
                        $roleKey = ($t['counterparty_role'] === 'customer' || $t['counterparty_role'] === 'buyer') ? 'buyer' : $t['counterparty_role'];
                        $cat = (!empty($t['unread_count']) && (int)$t['unread_count'] > 0) ? 'unread' : 'read';

                        // Avatar initials & color
                        $initial = strtoupper(substr($t['counterparty_name'], 0, 1));
                        $avatarBg = 'bg-purple-100 text-purple-800';
                        if ($roleKey === 'vendor') {
                            $avatarBg = 'bg-blue-100 text-blue-800';
                        } elseif ($roleKey === 'buyer') {
                            $avatarBg = 'bg-pink-100 text-pink-800';
                        } elseif ($roleKey === 'order_direct' || $roleKey === 'direct_watch') {
                            $avatarBg = 'bg-amber-100 text-amber-800';
                        }
                    ?>
                        <div onclick="selectConversation('<?= esc($t['key']) ?>')" 
                             data-key="<?= esc($t['key']) ?>"
                             data-category="<?= $cat ?>"
                             data-name="<?= esc($t['counterparty_name']) ?>"
                             data-badge="<?= esc($t['counterparty_badge']) ?>"
                             data-title="<?= esc($t['title']) ?>"
                             data-search="<?= strtolower(esc($t['counterparty_name'] . ' ' . $t['title'])) ?>"
                             class="thread-card p-3 rounded-2xl cursor-pointer transition flex items-start gap-3 <?= $isSelected ? 'bg-purple-50/90 border-2 border-purple-400 shadow-2xs' : 'hover:bg-slate-50 border border-transparent' ?>">
                            
                            <!-- Avatar -->
                            <div class="relative flex-shrink-0">
                                <div class="w-10 h-10 rounded-xl <?= $avatarBg ?> font-black text-sm flex items-center justify-center">
                                    <?= $initial ?>
                                </div>
                                <?php if ($isSelected): ?>
                                    <span class="absolute -bottom-0.5 -right-0.5 w-3 h-3 bg-emerald-500 border-2 border-white rounded-full"></span>
                                <?php endif; ?>
                            </div>

                            <!-- Info -->
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-1">
                                    <h4 class="text-xs font-bold text-slate-900 truncate"><?= esc($t['counterparty_name']) ?></h4>
                                    <span class="text-[10px] text-slate-400 font-mono flex-shrink-0"><?= esc($t['time_formatted'] ?? '') ?></span>
                                </div>

                                <div class="flex items-center gap-1.5 mt-0.5 flex-wrap">
                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-bold <?= $avatarBg ?>">
                                        <?= esc($t['counterparty_badge']) ?>
                                    </span>
                                </div>

                                <p class="text-[11px] text-slate-500 truncate mt-1">
                                    <?php if (!empty($t['last_sender'])): ?>
                                        <span class="font-medium text-slate-700"><?= esc($t['last_sender']) ?>:</span>
                                    <?php endif; ?>
                                    <?= esc($t['last_message'] ?: 'Mulai obrolan...') ?>
                                </p>
                            </div>

                            <?php if (!empty($t['unread_count']) && $t['unread_count'] > 0): ?>
                                <div class="unread-badge-wrap flex flex-col items-end gap-1 flex-shrink-0">
                                    <span class="px-2 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-black shadow-sm animate-pulse">
                                        <?= (int)$t['unread_count'] ?> baru
                                    </span>
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500 animate-ping"></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- RIGHT PANE: Chat Conversation Window (8 cols on desktop) -->
        <div class="lg:col-span-8 bg-white rounded-3xl border border-slate-200 shadow-sm flex flex-col h-[700px] overflow-hidden">
            
            <?php if (!$activeThread): ?>
                <!-- Empty state when no thread selected -->
                <div class="flex-1 flex flex-col items-center justify-center p-8 text-center space-y-4">
                    <div class="w-16 h-16 rounded-3xl bg-purple-50 text-purple-600 flex items-center justify-center">
                        <span class="material-symbols-outlined text-[36px]">chat_bubble_outline</span>
                    </div>
                    <h3 class="text-base font-bold text-slate-800">Pilih Percakapan untuk Memulai</h3>
                    <p class="text-xs text-slate-500 max-w-sm">
                        Pilih kontak dari daftar di sebelah kiri untuk melihat riwayat obrolan langsung antara Pembeli &amp; Penjual, atau buka <strong>Pusat Bantuan &amp; Tiket</strong> untuk menghubungi Tim AkuAda.
                    </p>
                    <a href="<?= $helpCenterRoute ?>" class="px-5 py-2.5 rounded-xl bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs inline-flex items-center gap-2 shadow-md">
                        <span class="material-symbols-outlined text-[18px]">support_agent</span>
                        <span><?= $helpCenterLabel ?></span>
                    </a>
                </div>
            <?php else: ?>
                <!-- Active Conversation Header -->
                <div class="p-4 sm:p-5 border-b border-slate-100 bg-white flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 flex-shrink-0">
                    <div class="flex items-center gap-3">
                        <div id="headerCounterpartyAvatar" class="w-11 h-11 rounded-2xl bg-purple-100 text-purple-800 font-black text-base flex items-center justify-center shadow-xs">
                            <?= strtoupper(substr($activeThread['counterparty_name'], 0, 1)) ?>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-extrabold text-slate-900" id="headerCounterpartyName"><?= esc($activeThread['counterparty_name']) ?></h3>
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-purple-100 text-purple-800" id="headerCounterpartyBadge">
                                    <?= esc($activeThread['counterparty_badge']) ?>
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5 flex items-center gap-1.5" id="headerThreadTitle">
                                <span class="w-2 h-2 rounded-full bg-emerald-500 inline-block"></span>
                                <span id="headerThreadTitleText"><?= esc($activeThread['title']) ?></span>
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 w-full sm:w-auto justify-end">
                        <button type="button" id="chatSoundBtn" onclick="toggleChatSound()" title="Aktif/Mute Suara Notifikasi" class="px-2.5 py-1.5 rounded-xl border border-slate-200 text-slate-700 hover:bg-slate-50 transition flex items-center gap-1.5 text-xs font-semibold">
                            <span class="material-symbols-outlined text-[17px] text-purple-600" id="chatSoundIcon">volume_up</span>
                            <span id="chatSoundLabel" class="hidden sm:inline text-[11px]">Suara ON</span>
                        </button>
                        <button type="button" onclick="loadMessages(true)" title="Segarkan Pesan" class="p-2 rounded-xl text-slate-500 hover:bg-slate-100 border border-slate-200 transition">
                            <span class="material-symbols-outlined text-[18px]">refresh</span>
                        </button>
                    </div>
                </div>

                <!-- Messages Scroll Area -->
                <div id="messagesContainer" class="flex-1 p-4 sm:p-6 overflow-y-auto space-y-4 bg-slate-50/50">
                    <div id="messagesLoading" class="text-center py-8">
                        <span class="material-symbols-outlined text-purple-600 animate-spin text-[28px]">progress_activity</span>
                        <p class="text-xs text-slate-400 mt-2">Memuat percakapan...</p>
                    </div>
                    <div id="messagesList" class="space-y-4"></div>
                </div>

                <?php if ($currentUserRole === 'admin'): ?>
                    <!-- Admin Read-Only Monitoring Footer -->
                    <div class="p-4 bg-amber-50/80 border-t border-amber-200 flex-shrink-0 flex flex-wrap items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-2 text-amber-950">
                            <span class="material-symbols-outlined text-amber-600 text-[20px]">visibility</span>
                            <div>
                                <strong class="block font-extrabold">Mode Monitoring Transaksi (Read-Only)</strong>
                                <span class="text-[11px] text-amber-800">Admin AkuAda hanya memantau percakapan Buyer &harr; Vendor di sini. Komunikasi resmi dengan pengguna dilakukan melalui <strong>Tiket Bantuan &amp; Resolusi</strong>.</span>
                            </div>
                        </div>
                        <a href="<?= base_url('admin/support-tickets') ?>" class="px-3.5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-[11px] inline-flex items-center gap-1 shadow-xs transition flex-shrink-0">
                            <span class="material-symbols-outlined text-[15px]">support_agent</span>
                            <span>Buka Tiket Bantuan</span>
                        </a>
                    </div>
                <?php else: ?>
                    <!-- Quick Action Chips for Fast Replies -->
                    <div class="px-4 py-2 bg-white border-t border-slate-100 flex items-center gap-1.5 overflow-x-auto text-[11px] scrollbar-none flex-shrink-0">
                        <span class="text-slate-400 font-bold text-[10px] mr-1 flex-shrink-0">Cepat:</span>
                        <?php if ($currentUserRole === 'customer'): ?>
                            <button type="button" onclick="insertQuickReply('Halo, apakah stok produk dan pilihan variannya tersedia?')" class="px-2.5 py-1 rounded-full bg-slate-100 hover:bg-purple-50 hover:text-purple-700 text-slate-600 border border-slate-200 transition whitespace-nowrap">Tanya stok &amp; varian</button>
                            <button type="button" onclick="insertQuickReply('Halo, mohon konfirmasi kesiapan barang dan estimasi jadwal pengiriman.')" class="px-2.5 py-1 rounded-full bg-slate-100 hover:bg-purple-50 hover:text-purple-700 text-slate-600 border border-slate-200 transition whitespace-nowrap">Kapan kirim?</button>
                            <button type="button" onclick="insertQuickReply('Terima kasih, pesanan telah kami terima dalam kondisi baik dan sesuai spesifikasi.')" class="px-2.5 py-1 rounded-full bg-slate-100 hover:bg-purple-50 hover:text-purple-700 text-slate-600 border border-slate-200 transition whitespace-nowrap">Barang diterima baik</button>
                        <?php else: ?>
                            <button type="button" onclick="insertQuickReply('Halo, stok dan varian yang ditanyakan tersedia. Silakan langsung checkout melalui katalog AkuAda.')" class="px-2.5 py-1 rounded-full bg-slate-100 hover:bg-blue-50 hover:text-blue-700 text-slate-600 border border-slate-200 transition whitespace-nowrap">Stok tersedia</button>
                            <button type="button" onclick="insertQuickReply('Pesanan PO saat ini sedang dalam penyiapan dan QC di gudang kami.')" class="px-2.5 py-1 rounded-full bg-slate-100 hover:bg-blue-50 hover:text-blue-700 text-slate-600 border border-slate-200 transition whitespace-nowrap">Penyiapan gudang</button>
                            <button type="button" onclick="insertQuickReply('Pesanan telah diserahkan ke pengiriman, mohon pantau status &amp; nomor resi di detail PO.')" class="px-2.5 py-1 rounded-full bg-slate-100 hover:bg-blue-50 hover:text-blue-700 text-slate-600 border border-slate-200 transition whitespace-nowrap">Status kirim</button>
                        <?php endif; ?>
                    </div>

                    <!-- Message Input Footer -->
                    <div class="p-4 bg-white border-t border-slate-200 flex-shrink-0 relative">
                        <!-- Popover Sematkan PO (Opsional — untuk menanyakan/komplain PO spesifik di isi chat) -->
                        <div id="poPickerPopover" class="hidden absolute bottom-full left-4 mb-2 w-80 max-w-[calc(100%-2rem)] bg-white rounded-2xl border border-purple-200 shadow-2xl p-3 z-30 space-y-2 text-xs">
                            <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                                <strong class="text-slate-900 font-extrabold flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-purple-600 text-[16px]">receipt_long</span>
                                    Sematkan PO ke Pesan Ini
                                </strong>
                                <button type="button" onclick="togglePoPicker(false)" class="text-slate-400 hover:text-slate-700 font-bold">✕</button>
                            </div>
                            <div id="poPickerList" class="max-h-48 overflow-y-auto space-y-1.5"></div>
                        </div>

                        <form id="chatSendForm" onsubmit="handleSendMessage(event)" enctype="multipart/form-data" class="flex items-end gap-2">
                            <?= csrf_field() ?>
                            <input type="hidden" id="activeConvKeyInput" name="conversation_key" value="<?= esc($activeKey) ?>">
                            <input type="hidden" id="activeOrderIdInput" name="order_id" value="">
                            <input type="file" id="chatAttachmentInput" name="attachment" accept=".pdf,.png,.jpg,.jpeg,.webp,.zip,.rar,.ai,.cdr,.psd,.svg" class="hidden" onchange="onChatAttachmentSelected(this)">

                            <button type="button" onclick="document.getElementById('chatAttachmentInput').click()" title="Lampirkan File Desain / Dokumen" class="p-3 rounded-2xl bg-purple-50 hover:bg-purple-100 text-purple-700 border border-purple-200 transition flex items-center justify-center flex-shrink-0 cursor-pointer">
                                <span class="material-symbols-outlined text-[18px]">attach_file</span>
                            </button>

                            <button type="button" id="pinPoTriggerBtn" onclick="togglePoPicker()" title="Sematkan Nomor PO (Opsional — saat membahas/komplain PO tertentu)" class="p-3 rounded-2xl bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 transition flex items-center justify-center flex-shrink-0 cursor-pointer">
                                <span class="material-symbols-outlined text-[18px]">receipt_long</span>
                            </button>

                            <div class="flex-1 relative">
                                <div id="chatPinnedPoBadge" class="hidden mb-1.5 px-3 py-1 rounded-xl bg-blue-50 border border-blue-200 text-[11px] text-blue-900 font-bold items-center justify-between">
                                    <span id="chatPinnedPoLabel" class="truncate flex items-center gap-1"></span>
                                    <button type="button" onclick="clearPinnedPo()" class="text-rose-600 hover:text-rose-800 ml-2 font-extrabold cursor-pointer">✕</button>
                                </div>
                                <div id="chatAttachmentBadge" class="hidden mb-1.5 px-3 py-1 rounded-xl bg-purple-50 border border-purple-200 text-[11px] text-purple-900 font-bold items-center justify-between">
                                    <span id="chatAttachmentName" class="truncate"></span>
                                    <button type="button" onclick="clearChatAttachment()" class="text-rose-600 hover:text-rose-800 ml-2 font-extrabold cursor-pointer">✕</button>
                                </div>
                                <textarea id="chatMessageInput" 
                                          name="message" 
                                          rows="2" 
                                          placeholder="Tulis pesan atau kirim detail desain ke <?= esc($activeThread['counterparty_name']) ?>..." 
                                          class="w-full px-4 py-2.5 text-xs rounded-2xl border border-slate-300 focus:border-purple-600 focus:ring-4 focus:ring-purple-100 bg-slate-50 focus:bg-white resize-none transition leading-relaxed"></textarea>
                            </div>

                            <button type="submit" id="chatSendButton" class="px-5 py-3 rounded-2xl bg-gradient-to-r from-purple-700 to-indigo-700 hover:from-purple-800 hover:to-indigo-800 text-white font-bold text-xs transition shadow-md shadow-purple-600/20 flex items-center gap-1.5 flex-shrink-0 cursor-pointer">
                                <span>Kirim</span>
                                <span class="material-symbols-outlined text-[16px]">send</span>
                            </button>
                        </form>
                        <div class="flex items-center justify-between mt-1.5 text-[10px] text-slate-500 px-1 gap-2">
                            <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[13px] text-amber-600">shield_lock</span> Filter Anti-Bypass Aktif: Dilarang membagikan No. HP/WA, email, nama PIC pribadi, rekening pribadi, atau link/nama web eksternal. Klik ikon <strong class="text-blue-700">PO</strong> jika ingin menyematkan PO tertentu.</span>
                            <span id="chatSendingIndicator" class="text-purple-600 font-bold hidden flex-shrink-0">Mengirim...</span>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
    $threadOrdersMap = [];
    foreach (($threads ?? []) as $thItem) {
        $threadOrdersMap[$thItem['key']] = $thItem['orders_list'] ?? [];
    }
?>
<script>
    let activeConversationKey = '<?= esc($activeKey) ?>';
    let pollInterval = null;
    const threadOrdersMap = <?= json_encode($threadOrdersMap, JSON_UNESCAPED_UNICODE) ?>;
    const initialPinnedOrderId = <?= (int)$initialPinnedOrderId ?>;

    document.addEventListener('DOMContentLoaded', function() {
        updateChatSoundUI();
        renderPoPickerList();

        // Jika dibuka langsung dari tombol "Chat Penjual" di halaman detail PO tertentu, sematkan PO tersebut otomatis di kotak input (bisa dihapus dengan X)
        if (initialPinnedOrderId > 0) {
            const list = threadOrdersMap[activeConversationKey] || [];
            const match = list.find(o => Number(o.id) === Number(initialPinnedOrderId));
            if (match) {
                pinPoToMessage(match.id, match.po_number);
            }
        }

        if (activeConversationKey) {
            loadMessages();
            // Start polling every 3.5 seconds
            pollInterval = setInterval(function() {
                loadMessages(false);
            }, 3500);
        }

        // Enter key to send message in textarea
        const msgInput = document.getElementById('chatMessageInput');
        if (msgInput) {
            msgInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    document.getElementById('chatSendForm').dispatchEvent(new Event('submit'));
                }
            });
        }
    });

    function selectConversation(key) {
        if (!key) return;
        activeConversationKey = key;
        
        // Update URL query without full reload
        const url = new URL(window.location);
        url.searchParams.set('key', key);
        window.history.pushState({}, '', url);

        // Update active card styling & header info
        document.querySelectorAll('.thread-card').forEach(card => {
            if (card.getAttribute('data-key') === key) {
                card.classList.add('bg-purple-50/90', 'border-2', 'border-purple-400', 'shadow-2xs');
                card.classList.remove('border-transparent');
                const cName = card.getAttribute('data-name') || '';
                const cBadge = card.getAttribute('data-badge') || '';
                const cTitle = card.getAttribute('data-title') || '';
                if (document.getElementById('headerCounterpartyName')) document.getElementById('headerCounterpartyName').textContent = cName;
                if (document.getElementById('headerCounterpartyBadge')) document.getElementById('headerCounterpartyBadge').textContent = cBadge;
                if (document.getElementById('headerThreadTitleText')) document.getElementById('headerThreadTitleText').textContent = cTitle;
                if (document.getElementById('headerCounterpartyAvatar') && cName) document.getElementById('headerCounterpartyAvatar').textContent = cName.charAt(0).toUpperCase();
                if (document.getElementById('chatMessageInput') && cName) document.getElementById('chatMessageInput').placeholder = 'Tulis pesan atau kirim detail desain ke ' + cName + '...';
            } else {
                card.classList.remove('bg-purple-50/90', 'border-2', 'border-purple-400', 'shadow-2xs');
                card.classList.add('border-transparent');
            }
        });

        // Update inputs & reset pinned PO for new contact
        const keyInput = document.getElementById('activeConvKeyInput');
        if (keyInput) keyInput.value = key;
        clearPinnedPo();
        togglePoPicker(false);
        renderPoPickerList();

        loadMessages(true);
    }

    function renderPoPickerList() {
        const listEl = document.getElementById('poPickerList');
        const triggerBtn = document.getElementById('pinPoTriggerBtn');
        if (!listEl) return;

        const orders = threadOrdersMap[activeConversationKey] || [];
        if (triggerBtn) {
            triggerBtn.classList.toggle('opacity-40', orders.length === 0);
        }

        if (orders.length === 0) {
            listEl.innerHTML = '<p class="text-[11px] text-slate-400 italic py-2 text-center">Belum ada transaksi PO dengan kontak ini.</p>';
            return;
        }

        let html = '';
        orders.forEach(o => {
            const totalFmt = new Intl.NumberFormat('id-ID').format(o.total_amount || 0);
            html += `
                <button type="button" onclick="pinPoToMessage(${o.id}, '${String(o.po_number).replace(/'/g, "\\'")}')" class="w-full text-left p-2.5 rounded-xl border border-slate-200 hover:border-blue-400 hover:bg-blue-50/60 transition flex items-center justify-between gap-2 cursor-pointer">
                    <div class="min-w-0">
                        <div class="font-mono font-bold text-blue-800 text-[11px] truncate">${o.po_number}</div>
                        <div class="text-[10px] text-slate-500">Rp ${totalFmt} &bull; ${String(o.order_status || '').replace(/_/g, ' ')}</div>
                    </div>
                    <span class="px-2 py-0.5 rounded-lg bg-blue-600 text-white text-[10px] font-bold flex-shrink-0">Pilih</span>
                </button>
            `;
        });
        listEl.innerHTML = html;
    }

    function togglePoPicker(forceState = null) {
        const pop = document.getElementById('poPickerPopover');
        if (!pop) return;
        const willShow = (forceState !== null) ? forceState : pop.classList.contains('hidden');
        if (willShow) {
            renderPoPickerList();
            pop.classList.remove('hidden');
        } else {
            pop.classList.add('hidden');
        }
    }

    function pinPoToMessage(orderId, poNumber) {
        const orderInput = document.getElementById('activeOrderIdInput');
        const badge = document.getElementById('chatPinnedPoBadge');
        const label = document.getElementById('chatPinnedPoLabel');
        if (orderInput) orderInput.value = orderId;
        if (label) label.innerHTML = '<span class="material-symbols-outlined text-[14px]">receipt_long</span> PO Disematkan: <span class="font-mono">' + poNumber + '</span>';
        if (badge) {
            badge.classList.remove('hidden');
            badge.classList.add('flex');
        }
        togglePoPicker(false);
        document.getElementById('chatMessageInput')?.focus();
    }

    function clearPinnedPo() {
        const orderInput = document.getElementById('activeOrderIdInput');
        const badge = document.getElementById('chatPinnedPoBadge');
        if (orderInput) orderInput.value = '';
        if (badge) {
            badge.classList.add('hidden');
            badge.classList.remove('flex');
        }
    }

    function loadMessages(showLoading = false) {
        if (!activeConversationKey) return;

        const loadingEl = document.getElementById('messagesLoading');
        const listEl = document.getElementById('messagesList');
        if (showLoading && loadingEl) loadingEl.style.display = 'block';

        fetch('<?= base_url('chat/messages') ?>/' + encodeURIComponent(activeConversationKey), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            if (loadingEl) loadingEl.style.display = 'none';
            if (data.status === 'success' && listEl) {
                renderMessages(data.messages, data.current_user_id, data.current_role);
                // Hapus badge "baru" pada kartu percakapan yang sedang dibuka (non-admin)
                if (data.current_role !== 'admin') {
                    const activeCard = document.querySelector(`.thread-card[data-key="${activeConversationKey}"]`);
                    if (activeCard) {
                        const badgeWrap = activeCard.querySelector('.unread-badge-wrap');
                        if (badgeWrap) badgeWrap.remove();
                    }
                }
            }
        })
        .catch(err => {
            if (loadingEl) loadingEl.style.display = 'none';
            console.error('Chat load error:', err);
        });
    }

    function renderMessages(messages, currentUserId, currentRole) {
        const listEl = document.getElementById('messagesList');
        if (!listEl) return;

        if (!messages || messages.length === 0) {
            listEl.innerHTML = `
                <div class="py-12 text-center text-slate-400 space-y-2">
                    <span class="material-symbols-outlined text-[36px] text-slate-300">forum</span>
                    <p class="text-xs">Belum ada percakapan pada topik ini.</p>
                    <p class="text-[11px] text-slate-400">Ketik pesan di bawah untuk memulai obrolan resmi.</p>
                </div>
            `;
            return;
        }

        let html = '';
        let lastDate = '';

        messages.forEach(m => {
            if (m.date_formatted !== lastDate) {
                lastDate = m.date_formatted;
                html += `
                    <div class="flex items-center justify-center my-3">
                        <span class="px-3 py-1 rounded-full bg-slate-200/70 text-slate-600 text-[10px] font-bold tracking-wide uppercase">
                            ${m.date_formatted}
                        </span>
                    </div>
                `;
            }

            const isMe = m.is_me;
            const roleBadgeClass = m.sender_role === 'vendor' ? 'bg-blue-100 text-blue-800' : (m.sender_role === 'admin' ? 'bg-purple-100 text-purple-900' : (m.sender_role === 'guest' ? 'bg-emerald-100 text-emerald-800' : 'bg-pink-100 text-pink-800'));
            const roleName = m.sender_role === 'vendor' ? 'Vendor' : (m.sender_role === 'admin' ? 'Superadmin' : (m.sender_role === 'guest' ? 'Tamu Publik' : 'Buyer'));

            const attachHtmlMe = m.attachment_path ? `<div class="mt-2 pt-2 border-t border-white/20"><a href="${m.attachment_path}" target="_blank" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-white/20 hover:bg-white/30 text-white font-bold text-[11px]"><span class="material-symbols-outlined text-[14px]">attach_file</span> Buka File Desain / Lampiran ↗</a></div>` : '';
            const attachHtmlOther = m.attachment_path ? `<div class="mt-2 pt-2 border-t border-slate-100"><a href="${m.attachment_path}" target="_blank" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-purple-50 hover:bg-purple-100 text-purple-800 border border-purple-200 font-bold text-[11px]"><span class="material-symbols-outlined text-[14px]">attach_file</span> Buka File Desain / Lampiran ↗</a></div>` : '';
            const poBadgeMe = m.po_number ? `<a href="${m.po_url || '#'}" target="_blank" class="mb-1.5 inline-flex items-center gap-1 px-2 py-0.5 rounded bg-white/15 hover:bg-white/25 text-[10px] font-mono font-bold text-purple-100 transition"><span class="material-symbols-outlined text-[12px]">receipt_long</span> ${m.po_number} ↗</a>` : '';
            const poBadgeOther = m.po_number ? `<a href="${m.po_url || '#'}" target="_blank" class="mb-1.5 inline-flex items-center gap-1 px-2 py-0.5 rounded bg-blue-50 hover:bg-blue-100 border border-blue-200 text-[10px] font-mono font-bold text-blue-800 transition"><span class="material-symbols-outlined text-[12px]">receipt_long</span> ${m.po_number} ↗</a>` : '';
            const showCompLabel = (m.sender_company_name && m.sender_company_name !== m.sender_name);

            if (isMe) {
                html += `
                    <div class="flex justify-end items-end gap-2">
                        <div class="max-w-md sm:max-w-lg space-y-1">
                            <div class="p-3.5 rounded-2xl rounded-tr-xs bg-gradient-to-r from-purple-700 to-indigo-700 text-white text-xs leading-relaxed shadow-sm">
                                ${poBadgeMe}
                                <div>${m.message}</div>
                                ${attachHtmlMe}
                            </div>
                            <div class="flex items-center justify-end gap-1 text-[10px] text-slate-400 font-mono">
                                <span>${m.time_formatted} WIB</span>
                                <span class="material-symbols-outlined text-[13px] text-emerald-500">done_all</span>
                            </div>
                        </div>
                    </div>
                `;
            } else {
                html += `
                    <div class="flex justify-start items-start gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-purple-100 text-purple-800 font-black text-xs flex items-center justify-center flex-shrink-0 mt-0.5">
                            ${(m.sender_name || 'U').charAt(0).toUpperCase()}
                        </div>
                        <div class="max-w-md sm:max-w-lg space-y-1">
                            <div class="flex items-center gap-1.5 text-[11px] flex-wrap">
                                <strong class="text-slate-900 font-bold">${m.sender_name}</strong>
                                ${showCompLabel ? '<span class="text-slate-500 font-semibold text-[10px]">(' + m.sender_company_name + ')</span>' : ''}
                                <span class="px-1.5 py-0.2 rounded text-[9px] font-bold ${roleBadgeClass}">${roleName}</span>
                            </div>
                            <div class="p-3.5 rounded-2xl rounded-tl-xs bg-white border border-slate-200/90 text-slate-800 text-xs leading-relaxed shadow-2xs">
                                ${poBadgeOther}
                                <div>${m.message}</div>
                                ${attachHtmlOther}
                            </div>
                            <div class="text-[10px] text-slate-400 font-mono">
                                <span>${m.time_formatted} WIB</span>
                            </div>
                        </div>
                    </div>
                `;
            }
        });

        // Check if new message arrived to play chime
        if (typeof window.lastChatMsgCount !== 'undefined' && messages.length > window.lastChatMsgCount) {
            const newest = messages[messages.length - 1];
            if (!newest.is_me && typeof AkuAdaAudio !== 'undefined') {
                AkuAdaAudio.playChime('chat');
            }
        }
        window.lastChatMsgCount = messages.length;

        // Only update if changed or first render
        const wasScrolledToBottom = (listEl.scrollHeight - listEl.clientHeight <= listEl.scrollTop + 50);
        listEl.innerHTML = html;
        if (wasScrolledToBottom) {
            scrollMessagesToBottom();
        }
    }

    function updateChatSoundUI() {
        const isMuted = typeof AkuAdaAudio !== 'undefined' ? AkuAdaAudio.isMuted() : false;
        const icon = document.getElementById('chatSoundIcon');
        const label = document.getElementById('chatSoundLabel');
        if (icon) icon.textContent = isMuted ? 'volume_off' : 'volume_up';
        if (label) label.textContent = isMuted ? 'Suara Mute' : 'Suara ON';
    }

    function toggleChatSound() {
        if (typeof AkuAdaAudio !== 'undefined') {
            const unmuted = AkuAdaAudio.toggleMute();
            updateChatSoundUI();
            if (unmuted) {
                AkuAdaAudio.playChime('chat');
            }
        }
    }

    function scrollMessagesToBottom() {
        const container = document.getElementById('messagesContainer');
        if (container) {
            container.scrollTop = container.scrollHeight;
        }
    }

    function onChatAttachmentSelected(fileInput) {
        const badge = document.getElementById('chatAttachmentBadge');
        const nameEl = document.getElementById('chatAttachmentName');
        if (fileInput.files && fileInput.files.length > 0) {
            if (nameEl) nameEl.textContent = '📎 ' + fileInput.files[0].name;
            if (badge) {
                badge.classList.remove('hidden');
                badge.classList.add('flex');
            }
        } else {
            clearChatAttachment();
        }
    }

    function clearChatAttachment() {
        const fileInput = document.getElementById('chatAttachmentInput');
        const badge = document.getElementById('chatAttachmentBadge');
        if (fileInput) fileInput.value = '';
        if (badge) {
            badge.classList.add('hidden');
            badge.classList.remove('flex');
        }
    }

    function handleSendMessage(e) {
        e.preventDefault();
        const input = document.getElementById('chatMessageInput');
        const fileInput = document.getElementById('chatAttachmentInput');
        const text = input ? input.value.trim() : '';
        const hasFile = fileInput && fileInput.files && fileInput.files.length > 0;
        if (!text && !hasFile) return;

        const sendBtn = document.getElementById('chatSendButton');
        const indicator = document.getElementById('chatSendingIndicator');
        if (sendBtn) sendBtn.disabled = true;
        if (indicator) indicator.classList.remove('hidden');

        const formData = new FormData(document.getElementById('chatSendForm'));

        fetch('<?= base_url('chat/send') ?>', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            if (sendBtn) sendBtn.disabled = false;
            if (indicator) indicator.classList.add('hidden');
            if (data.status === 'success') {
                input.value = '';
                clearChatAttachment();
                clearPinnedPo();
                loadMessages(false);
                setTimeout(scrollMessagesToBottom, 150);
            } else if (data.status === 'blocked') {
                if (window.AkuAdaAlert) {
                    AkuAdaAlert.warning('Pesan Diblokir Sistem Keamanan', data.message || 'Pesan mengandung kontak atau tautan yang dilarang.');
                } else {
                    alert(data.message || 'Pesan diblokir sistem keamanan.');
                }
            } else {
                if (window.AkuAdaAlert) {
                    AkuAdaAlert.toast('error', data.message || 'Gagal mengirim pesan.');
                } else {
                    alert(data.message || 'Gagal mengirim pesan.');
                }
            }
        })
        .catch(err => {
            if (sendBtn) sendBtn.disabled = false;
            if (indicator) indicator.classList.add('hidden');
            console.error('Send message error:', err);
            if (window.AkuAdaAlert) {
                AkuAdaAlert.toast('error', 'Terjadi kesalahan saat mengirim pesan.');
            } else {
                alert('Terjadi kesalahan saat mengirim pesan.');
            }
        });
    }

    function insertQuickReply(text) {
        const input = document.getElementById('chatMessageInput');
        if (input) {
            input.value = text;
            input.focus();
        }
    }

    function filterConversationList() {
        const q = (document.getElementById('chatSearchInput')?.value || '').toLowerCase();
        document.querySelectorAll('.thread-card').forEach(card => {
            const searchData = card.getAttribute('data-search') || '';
            if (searchData.includes(q)) {
                card.style.display = 'flex';
            } else {
                card.style.display = 'none';
            }
        });
    }

    function filterCategory(category, btn) {
        document.querySelectorAll('.cat-pill').forEach(p => {
            p.classList.remove('active', 'bg-purple-700', 'text-white');
            p.classList.add('bg-white', 'text-slate-600', 'border', 'border-slate-200');
        });
        btn.classList.add('active', 'bg-purple-700', 'text-white');
        btn.classList.remove('bg-white', 'text-slate-600', 'border');

        document.querySelectorAll('.thread-card').forEach(card => {
            const cardCat = card.getAttribute('data-category') || '';
            if (category === 'all' || cardCat === category) {
                card.style.display = 'flex';
            } else {
                card.style.display = 'none';
            }
        });
    }
</script>
