<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ระบบแจ้งซ่อมภายในโรงแรม - Hotel Maintenance Pro</title>
  
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <script src="https://unpkg.com/react@18/umd/react.production.min.js"></script>
  <script src="https://unpkg.com/react-dom@18/umd/react-dom.production.min.js"></script>
  <script src="https://unpkg.com/@babel/standalone/babel.min.js"></script>
  <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">

  <style>
    body { font-family: 'Prompt', sans-serif; }
    .glass-effect {
      background: rgba(255, 255, 255, 0.85);
      backdrop-filter: blur(12px);
      -webkit-backdrop-filter: blur(12px);
    }
  </style>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen selection:bg-indigo-500 selection:text-white">

  <div id="root"></div>

  <script type="text/babel">
    const { useState, useEffect, useRef } = React;

    const TECH_DEPTS = [
      "Electrical – แผนกช่างไฟฟ้า",
      "HVAC (Air Conditioning) – แผนกช่างระบบปรับอากาศ",
      "Plumbing – แผนกช่างประปา",
      "Mechanical – แผนกช่างเครื่องกล",
      "Civil – แผนกช่างอาคาร",
      "Pool – แผนกช่างสระว่ายน้ำ",
      "Fire Protection – แผนกช่างระบบป้องกันอัคคีภัย",
      "General Maintenance – แผนกช่างซ่อมบำรุงทั่วไป",
      "Carpenter – แผนกช่างไม้",
      "Painter – แผนกช่างสี",
      "IT / Network – แผนกเทคโนโลยีสารสนเทศ",
      "Others – ช่างอื่น ๆ"
    ];

    function App() {
      const [userRole, setUserRole] = useState(null); 
      const [userDept, setUserDept] = useState('');
      const [tickets, setTickets] = useState([]);
      const [currentTicket, setCurrentTicket] = useState(null);
      const [view, setView] = useState('list'); 

      const [authMode, setAuthMode] = useState('login');
      const [authUsername, setAuthUsername] = useState('');
      const [authPassword, setAuthPassword] = useState('');
      const [authRole, setAuthRole] = useState('department');
      const [authError, setAuthError] = useState('');

      const [formData, setFormData] = useState({ targetTech: TECH_DEPTS[0], description: '', file: null });
      const [filePreview, setFilePreview] = useState(null);
      const [messages, setMessages] = useState([]);
      const [chatText, setChatText] = useState('');
      const [chatFile, setChatFile] = useState(null);
      const [chatFilePreview, setChatFilePreview] = useState(null);
      const [searchTerm, setSearchTerm] = useState('');
      const [isUploading, setIsUploading] = useState(false);

      const chatEndRef = useRef(null);
      const chatFileInputRef = useRef(null);

      useEffect(() => {
        const fetchTickets = () => {
          fetch('api.php?action=get_tickets')
            .then(res => res.json())
            .then(data => setTickets(data))
            .catch(err => console.error(err));
        };

        fetchTickets();
        const interval = setInterval(fetchTickets, 3000);
        return () => clearInterval(interval);
      }, []);

      useEffect(() => {
        if (!currentTicket) return;
        
        const fetchMessages = () => {
          fetch(`api.php?action=get_messages&ticket_id=${currentTicket.id}`)
            .then(res => res.json())
            .then(data => {
              setMessages(data);
            })
            .catch(err => console.error(err));
        };

        fetchMessages();
        const interval = setInterval(fetchMessages, 2000);
        return () => clearInterval(interval);
      }, [currentTicket]);

      useEffect(() => {
        chatEndRef.current?.scrollIntoView({ behavior: 'smooth' });
      }, [messages]);

      useEffect(() => {
        if (window.lucide) window.lucide.createIcons();
      });

      const handleAuth = async (e) => {
        e.preventDefault();
        setAuthError('');

        if (authMode === 'login') {
          const res = await fetch("api.php?action=login", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ username: authUsername, password: authPassword })
          }).then(r => r.json());

          if (res.status === 'success') {
            setUserRole(res.user.role);
            setUserDept(res.user.username);
            setAuthPassword('');
          } else {
            setAuthError(res.message);
          }
        } else {
          const res = await fetch("api.php?action=register", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ username: authUsername, password: authPassword, role: authRole })
          }).then(r => r.json());

          if (res.status === 'success') {
            alert("สร้างบัญชีสำเร็จ! กรุณาเข้าสู่ระบบ");
            setAuthMode('login');
            setAuthPassword('');
          } else {
            setAuthError(res.message);
          }
        }
      };

      const handleCreateTicket = async () => {
        setIsUploading(true);
        let mediaUrl = "";
        if (formData.file) {
          const bodyData = new FormData();
          bodyData.append("file", formData.file);
          const uploadRes = await fetch("upload.php", { method: "POST", body: bodyData }).then(r => r.json());
          if (uploadRes.status === "success") mediaUrl = uploadRes.url;
        }

        const payload = {
          sender_dept: userDept,
          target_tech: formData.targetTech,
          description: formData.description,
          media_url: mediaUrl
        };

        const res = await fetch("api.php?action=create_ticket", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify(payload)
        }).then(r => r.json());

        setIsUploading(false);
        if (res.status === "success") {
          setCurrentTicket({ id: res.id, ticket_code: res.ticket_code, ...payload, status: 'รอช่างตอบรับ' });
          setView('chat');
          setFormData({ targetTech: TECH_DEPTS[0], description: '', file: null });
          setFilePreview(null);
        }
      };

      const updateStatus = async (status) => {
        if (!currentTicket) return;
        await fetch("api.php?action=update_status", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ ticket_id: currentTicket.id, status })
        });
        setCurrentTicket({...currentTicket, status});
      };

      const sendChatMessage = async (e) => {
        e.preventDefault();
        if (!chatText.trim() && !chatFile) return;

        setIsUploading(true);
        let mediaUrl = "";
        if (chatFile) {
          const bodyData = new FormData();
          bodyData.append("file", chatFile);
          const uploadRes = await fetch("upload.php", { method: "POST", body: bodyData }).then(r => r.json());
          if (uploadRes.status === "success") mediaUrl = uploadRes.url;
        }

        await fetch("api.php?action=send_message", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            ticket_id: currentTicket.id,
            sender: userDept,
            message: chatText,
            media_url: mediaUrl
          })
        });

        setIsUploading(false);
        setChatText('');
        setChatFile(null);
        setChatFilePreview(null);
      };

      const handleChatFileSelect = (e) => {
        const file = e.target.files[0];
        if (file) {
          setChatFile(file);
          setChatFilePreview(URL.createObjectURL(file));
        }
      };

      const getStatusBadgeClass = (status) => {
        switch (status) {
          case 'รับทราบ': return 'bg-amber-100 text-amber-800 border-amber-300';
          case 'รอดำเนินการ': return 'bg-blue-100 text-blue-800 border-blue-300';
          case 'เสร็จงาน': return 'bg-emerald-100 text-emerald-800 border-emerald-300';
          case 'ปฏิเสธ': return 'bg-rose-100 text-rose-800 border-rose-300';
          case 'ปิดงาน': return 'bg-slate-200 text-slate-700 border-slate-300';
          default: return 'bg-sky-100 text-sky-800 border-sky-300';
        }
      };

      return (
        <div className="min-h-screen flex flex-col bg-slate-100">
          {userRole && (
            <header className="sticky top-0 z-50 glass-effect border-b border-slate-200/80 shadow-sm">
              <div className="max-w-5xl mx-auto px-4 py-3 flex justify-between items-center">
                <div className="flex items-center space-x-3">
                  <div className="bg-gradient-to-tr from-indigo-600 to-violet-500 text-white p-2.5 rounded-2xl shadow-md shadow-indigo-200">
                    <i data-lucide="wrench" className="w-5 h-5"></i>
                  </div>
                  <div>
                    <h1 className="font-bold text-slate-800 text-base leading-tight">Hotel Maintenance</h1>
                    <p className="text-[11px] font-medium text-indigo-600">ระบบแจ้งซ่อมภายในโรงแรม Pro</p>
                  </div>
                </div>
                <div className="flex items-center gap-3">
                  <div className="text-right hidden sm:block">
                    <span className="text-xs font-semibold text-slate-700 block">{userDept}</span>
                    <span className="text-[10px] text-indigo-600 capitalize bg-indigo-50 px-2 py-0.5 rounded-full font-medium">Role: {userRole}</span>
                  </div>
                  <button onClick={() => setUserRole(null)} className="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-xl transition-all" title="ออกจากระบบ">
                    <i data-lucide="log-out" className="w-5 h-5"></i>
                  </button>
                </div>
              </div>
            </header>
          )}

          <main className="max-w-5xl mx-auto p-4 flex-1 w-full flex flex-col justify-center">
            {!userRole && (
              <div className="flex items-center justify-center my-8">
                <div className="bg-white/90 backdrop-blur-md p-8 sm:p-10 rounded-3xl shadow-2xl shadow-indigo-100 border border-slate-100 max-w-md w-full relative overflow-hidden">
                  <div className="absolute top-0 left-0 right-0 h-2 bg-gradient-to-r from-indigo-500 via-purple-500 to-pink-500"></div>
                  <div className="text-center mb-8">
                    <div className="bg-gradient-to-tr from-indigo-600 to-violet-500 w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-4 text-white shadow-lg shadow-indigo-200">
                      <i data-lucide="wrench" className="w-8 h-8"></i>
                    </div>
                    <h2 className="text-2xl font-bold text-slate-800">
                      {authMode === 'login' ? 'เข้าสู่ระบบแจ้งซ่อม' : 'สร้างบัญชีผู้ใช้ใหม่'}
                    </h2>
                    <p className="text-xs text-slate-400 mt-1">
                      {authMode === 'login' ? 'กรอกชื่อผู้ใช้และรหัสผ่านเพื่อเข้าใช้งาน' : 'ลงทะเบียนบัญชีสำหรับแผนก หรือทีมช่าง'}
                    </p>
                  </div>

                  {authError && (
                    <div className="bg-rose-50 border border-rose-200 text-rose-600 p-3 rounded-2xl text-xs mb-5 text-center font-medium">
                      {authError}
                    </div>
                  )}

                  <form onSubmit={handleAuth} className="space-y-4">
                    <div>
                      <label className="text-xs font-semibold text-slate-600 mb-1.5 block">ชื่อผู้ใช้ / แผนก</label>
                      <input 
                        type="text" 
                        placeholder="เช่น housekeeping หรือ ช่างไฟฟ้า" 
                        value={authUsername}
                        onChange={(e) => setAuthUsername(e.target.value)}
                        className="w-full px-4 py-3.5 rounded-2xl bg-slate-50 border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-all"
                        required
                      />
                    </div>

                    <div>
                      <label className="text-xs font-semibold text-slate-600 mb-1.5 block">รหัสผ่าน</label>
                      <input 
                        type="password" 
                        placeholder="••••••••" 
                        value={authPassword}
                        onChange={(e) => setAuthPassword(e.target.value)}
                        className="w-full px-4 py-3.5 rounded-2xl bg-slate-50 border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-all"
                        required
                      />
                    </div>

                    {authMode === 'register' && (
                      <div>
                        <label className="text-xs font-semibold text-slate-600 mb-1.5 block">ประเภทผู้ใช้งาน</label>
                        <select 
                          value={authRole}
                          onChange={(e) => setAuthRole(e.target.value)}
                          className="w-full px-4 py-3.5 rounded-2xl bg-slate-50 border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-all"
                        >
                          <option value="department">แผนกทั่วไป / ผู้แจ้งซ่อม (Department)</option>
                          <option value="engineer">แผนกช่าง / ผู้ซ่อม (Engineer)</option>
                        </select>
                      </div>
                    )}

                    <button type="submit" className="w-full bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 text-white font-semibold py-3.5 rounded-2xl text-xs shadow-lg shadow-indigo-200 transition-all transform active:scale-[0.99]">
                      {authMode === 'login' ? 'เข้าสู่ระบบ' : 'ยืนยันลงทะเบียน'}
                    </button>
                  </form>

                  <div className="mt-6 text-center border-t pt-4 border-slate-100">
                    <button 
                      onClick={() => { setAuthMode(authMode === 'login' ? 'register' : 'login'); setAuthError(''); }}
                      className="text-xs text-indigo-600 font-semibold hover:text-indigo-800 transition-colors"
                    >
                      {authMode === 'login' ? 'ยังไม่มีบัญชี? สมัครใช้งานใหม่ที่นี่' : 'มีบัญชีแล้ว? กลับไปหน้าเข้าสู่ระบบ'}
                    </button>
                  </div>
                </div>
              </div>
            )}

            {userRole === 'admin' && (
              <div className="space-y-6">
                <div className="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                  <div>
                    <h2 className="font-bold text-slate-800 text-lg">แดชบอร์ดผู้ดูแลระบบ (Admin)</h2>
                    <p className="text-xs text-slate-500">ติดตามและตรวจสอบภาพรวมงานแจ้งซ่อมทั้งหมด</p>
                  </div>
                  <div className="relative w-full sm:w-64">
                    <input 
                      type="text" 
                      placeholder="ค้นหางาน, แผนก, รายละเอียด..." 
                      value={searchTerm}
                      onChange={(e) => setSearchTerm(e.target.value)}
                      className="w-full pl-9 pr-4 py-2 rounded-xl text-xs bg-white border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 shadow-sm"
                    />
                    <i data-lucide="search" className="w-4 h-4 text-slate-400 absolute left-3 top-2.5"></i>
                  </div>
                </div>

                <div className="bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xl shadow-slate-200/50">
                  <h3 className="font-bold text-sm text-slate-700 mb-4 flex items-center gap-2">
                    <i data-lucide="file-text" className="w-4 h-4 text-indigo-600"></i>
                    รายการใบแจ้งซ่อมย้อนหลังทั้งหมด
                  </h3>
                  <div className="space-y-3">
                    {tickets.filter(t => t.description?.includes(searchTerm) || t.sender_dept?.includes(searchTerm) || t.target_tech?.includes(searchTerm)).map(t => (
                      <div key={t.id} className="p-4 bg-slate-50 rounded-2xl text-xs flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 border border-slate-200/60 hover:bg-indigo-50/30 transition-all">
                        <div>
                          <div className="flex items-center gap-2 mb-1">
                            <span className="font-bold text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded-lg border border-indigo-100">{t.ticket_code}</span>
                            <span className="font-semibold text-slate-800">{t.sender_dept}</span> 
                            <i data-lucide="arrow-right" className="w-3 h-3 text-slate-400"></i> 
                            <span className="text-slate-600">{t.target_tech}</span>
                          </div>
                          <p className="text-slate-600">{t.description}</p>
                        </div>
                        <span className={`px-3 py-1 rounded-full font-semibold text-[10px] border ${getStatusBadgeClass(t.status)}`}>
                          {t.status}
                        </span>
                      </div>
                    ))}
                  </div>
                </div>
              </div>
            )}

            {(userRole === 'department' || userRole === 'engineer') && (
              <div className="max-w-2xl mx-auto w-full space-y-4">
                {view === 'list' && (
                  <div className="space-y-4">
                    <div className="flex justify-between items-center bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
                      <div>
                        <h2 className="font-bold text-slate-800 text-sm">รายการใบแจ้งซ่อม</h2>
                        <p className="text-[11px] text-slate-400">คลิกที่รายการเพื่อเปิดดูรายละเอียด/ห้องแชท</p>
                      </div>
                      {userRole === 'department' && (
                        <button onClick={() => setView('form')} className="bg-gradient-to-r from-indigo-600 to-violet-600 text-white text-xs px-4 py-2.5 rounded-xl font-semibold shadow-md shadow-indigo-100 hover:shadow-indigo-200 transition-all flex items-center gap-1.5">
                          <i data-lucide="plus" className="w-4 h-4"></i> แจ้งซ่อมงานใหม่
                        </button>
                      )}
                    </div>

                    <div className="space-y-3">
                      {tickets.length === 0 ? (
                        <div className="text-center py-12 bg-white rounded-3xl border border-dashed border-slate-300">
                          <i data-lucide="inbox" className="w-10 h-10 mx-auto text-slate-300 mb-2"></i>
                          <p className="text-xs font-medium text-slate-400">ยังไม่มีรายการแจ้งซ่อมในระบบ</p>
                        </div>
                      ) : (
                        tickets.map(t => (
                          <div 
                            key={t.id} 
                            onClick={() => { setCurrentTicket(t); setView('chat'); }}
                            className="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md hover:border-indigo-300 transition-all cursor-pointer flex justify-between items-center group"
                          >
                            <div className="space-y-1">
                              <div className="flex items-center gap-2">
                                <span className="text-xs font-bold text-indigo-600 bg-indigo-50 px-2.5 py-0.5 rounded-lg border border-indigo-100">{t.ticket_code}</span>
                                <span className="text-xs font-medium text-slate-500">{t.sender_dept}</span>
                              </div>
                              <p className="text-xs font-semibold text-slate-800 group-hover:text-indigo-600 transition-colors">{t.description}</p>
                              <p className="text-[10px] text-slate-400">ถึง: {t.target_tech}</p>
                            </div>
                            <span className={`text-[10px] px-3 py-1 rounded-full border font-bold ${getStatusBadgeClass(t.status)}`}>
                              {t.status}
                            </span>
                          </div>
                        ))
                      )}
                    </div>
                  </div>
                )}

                {view === 'form' && (
                  <div className="bg-white p-6 sm:p-8 rounded-3xl border border-slate-200/80 shadow-xl shadow-slate-200/50 space-y-5">
                    <button onClick={() => setView('list')} className="text-xs text-slate-400 hover:text-indigo-600 flex items-center gap-1 font-medium transition-colors">
                      <i data-lucide="chevron-left" className="w-4 h-4"></i> ย้อนกลับ
                    </button>
                    <div>
                      <h2 className="font-bold text-slate-800 text-base">สร้างใบแจ้งซ่อมงานใหม่</h2>
                      <p className="text-xs text-slate-400">ระบุรายละเอียดปัญหาและส่งตรงถึงทีมช่าง</p>
                    </div>
                    
                    <div className="space-y-4">
                      <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1.5">เลือกแผนกช่างรับงาน</label>
                        <select 
                          value={formData.targetTech}
                          onChange={(e) => setFormData({...formData, targetTech: e.target.value})}
                          className="w-full p-3 bg-slate-50 border border-slate-200 rounded-2xl text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500"
                        >
                          {TECH_DEPTS.map((t, i) => <option key={i} value={t}>{t}</option>)}
                        </select>
                      </div>

                      <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1.5">รายละเอียดงาน / ปัญหาที่พบ</label>
                        <textarea 
                          rows="3" 
                          placeholder="อธิบายรายละเอียด เช่น แอร์ห้อง 302 มีน้ำหยดลงพื้น..."
                          value={formData.description}
                          onChange={(e) => setFormData({...formData, description: e.target.value})}
                          className="w-full p-3 bg-slate-50 border border-slate-200 rounded-2xl text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500"
                        ></textarea>
                      </div>

                      <div>
                        <label className="block text-xs font-bold text-slate-700 mb-1.5">แนบรูปภาพประกอบ (ถ้ามี)</label>
                        <input 
                          type="file" 
                          accept="image/*"
                          onChange={(e) => {
                            const file = e.target.files[0];
                            if(file) {
                              setFormData({...formData, file});
                              setFilePreview(URL.createObjectURL(file));
                            }
                          }}
                          className="text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100"
                        />
                        {filePreview && (
                          <div className="mt-3 relative inline-block">
                            <img src={filePreview} className="h-28 rounded-xl object-cover border border-slate-200 shadow-sm" />
                          </div>
                        )}
                      </div>

                      <button 
                        onClick={() => setView('preview')}
                        disabled={!formData.description}
                        className="w-full bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 disabled:opacity-50 text-white font-semibold py-3.5 rounded-2xl text-xs shadow-lg shadow-indigo-200 transition-all"
                      >
                        ตรวจสอบข้อมูลก่อนส่ง
                      </button>
                    </div>
                  </div>
                )}

                {view === 'preview' && (
                  <div className="bg-white p-6 sm:p-8 rounded-3xl border border-slate-200/80 shadow-xl shadow-slate-200/50 space-y-5">
                    <h2 className="font-bold text-slate-800 text-base">ยืนยันการส่งข้อมูล</h2>
                    <div className="bg-slate-50 p-4 rounded-2xl text-xs space-y-2 border border-slate-200/60">
                      <p><span className="text-slate-400">ช่างที่เรียก:</span> <strong className="text-slate-700">{formData.targetTech}</strong></p>
                      <p><span className="text-slate-400">รายละเอียด:</span> <span className="text-slate-700">{formData.description}</span></p>
                      {filePreview && <img src={filePreview} className="h-32 rounded-xl object-cover mt-2 border" />}
                    </div>

                    <div className="flex gap-3">
                      <button onClick={() => setView('form')} className="w-1/2 bg-slate-100 hover:bg-slate-200 text-slate-700 py-3 rounded-2xl text-xs font-semibold transition-all">แก้ไข</button>
                      <button 
                        onClick={handleCreateTicket} 
                        disabled={isUploading}
                        className="w-1/2 bg-gradient-to-r from-indigo-600 to-violet-600 text-white py-3 rounded-2xl text-xs font-semibold shadow-md shadow-indigo-200 transition-all"
                      >
                        {isUploading ? 'กำลังส่งข้อมูล...' : 'ยืนยันส่งงาน'}
                      </button>
                    </div>
                  </div>
                )}

                {view === 'chat' && currentTicket && (
                  <div className="space-y-3">
                    <div className="flex justify-between items-center">
                      <button onClick={() => setView('list')} className="text-xs text-indigo-600 font-semibold flex items-center gap-1 hover:underline">
                        <i data-lucide="chevron-left" className="w-4 h-4"></i> กลับไปหน้ารายการ
                      </button>
                      <span className="text-xs font-bold text-slate-400">{currentTicket.ticket_code}</span>
                    </div>

                    {userRole === 'engineer' && (
                      <div className="bg-white p-2 rounded-2xl border border-slate-200/80 shadow-sm flex flex-wrap justify-between gap-1">
                        {['รับทราบ', 'รอดำเนินการ', 'เสร็จงาน', 'ปฏิเสธ', 'ปิดงาน'].map(s => (
                          <button 
                            key={s} 
                            onClick={() => updateStatus(s)}
                            className="flex-1 min-w-[60px] bg-indigo-50 hover:bg-indigo-600 hover:text-white text-indigo-700 text-[11px] font-bold py-2 rounded-xl transition-all border border-indigo-100"
                          >
                            {s}
                          </button>
                        ))}
                      </div>
                    )}

                    {/* Chat Container */}
                    <div className="bg-white rounded-3xl border border-slate-200/80 shadow-xl shadow-slate-200/50 overflow-hidden flex flex-col h-[520px]">
                      {/* Chat Header */}
                      <div className="bg-gradient-to-r from-indigo-600 via-indigo-700 to-violet-700 text-white p-4 flex justify-between items-center shadow-md">
                        <div>
                          <p className="font-bold text-sm leading-tight">{currentTicket.target_tech}</p>
                          <p className="text-[11px] text-indigo-100">ผู้แจ้ง: {currentTicket.sender_dept}</p>
                        </div>
                        <span className={`px-3 py-1 rounded-full text-[10px] font-bold border ${getStatusBadgeClass(currentTicket.status)}`}>
                          {currentTicket.status}
                        </span>
                      </div>

                      {/* Chat Messages */}
                      <div className="flex-1 p-4 overflow-y-auto space-y-3 bg-slate-50/60 text-xs">
                        {messages.map(m => (
                          <div key={m.id} className={`flex flex-col ${m.is_system == 1 ? 'items-center' : (m.sender === userDept ? 'items-end' : 'items-start')}`}>
                            {m.is_system == 1 ? (
                              <span className="text-[10px] bg-slate-200/80 text-slate-600 px-3 py-1 rounded-full font-medium my-1 shadow-2xs">{m.message}</span>
                            ) : (
                              <div className={`max-w-[80%] ${m.sender === userDept ? 'items-end' : 'items-start'} flex flex-col`}>
                                <span className="text-[10px] font-medium text-slate-400 mb-0.5 px-1">{m.sender}</span>
                                <div className={`p-3.5 rounded-2xl shadow-sm ${m.sender === userDept ? 'bg-indigo-600 text-white rounded-tr-none' : 'bg-white border border-slate-200/80 text-slate-800 rounded-tl-none'}`}>
                                  {m.media_url && (
                                    <a href={m.media_url} target="_blank" rel="noreferrer" className="block mb-2">
                                      <img src={m.media_url} className="max-h-48 rounded-xl object-cover hover:opacity-95 transition-opacity" />
                                    </a>
                                  )}
                                  {m.message && <p className="leading-relaxed whitespace-pre-wrap">{m.message}</p>}
                                  
                                  {/* Timestamp */}
                                  <div className={`text-[9px] mt-1.5 text-right font-light ${m.sender === userDept ? 'text-indigo-200' : 'text-slate-400'}`}>
                                    {m.time_sent || ''}
                                  </div>
                                </div>
                              </div>
                            )}
                          </div>
                        ))}
                        <div ref={chatEndRef} />
                      </div>

                      {/* Chat File Preview Area */}
                      {chatFilePreview && (
                        <div className="p-2 bg-slate-100 border-t border-slate-200 flex items-center justify-between">
                          <div className="flex items-center gap-2">
                            <img src={chatFilePreview} className="w-10 h-10 rounded-lg object-cover border" />
                            <span className="text-[10px] text-slate-600 font-medium truncate max-w-[180px]">{chatFile?.name}</span>
                          </div>
                          <button 
                            onClick={() => { setChatFile(null); setChatFilePreview(null); }}
                            className="text-slate-400 hover:text-rose-500 p-1"
                          >
                            <i data-lucide="x" className="w-4 h-4"></i>
                          </button>
                        </div>
                      )}

                      {/* Chat Input Bar */}
                      <form onSubmit={sendChatMessage} className="p-3 bg-white border-t border-slate-200/80 flex items-center gap-2">
                        {/* Hidden Input for Camera / Photos */}
                        <input 
                          type="file" 
                          accept="image/*"
                          capture="environment"
                          ref={chatFileInputRef}
                          onChange={handleChatFileSelect}
                          className="hidden"
                        />
                        
                        {/* Camera Button */}
                        <button 
                          type="button" 
                          onClick={() => chatFileInputRef.current?.click()}
                          className="p-2.5 text-slate-500 hover:text-indigo-600 hover:bg-indigo-50 rounded-xl transition-all"
                          title="ถ่ายรูป / แนบรูปภาพ"
                        >
                          <i data-lucide="camera" className="w-5 h-5"></i>
                        </button>

                        <input 
                          type="text" 
                          placeholder="พิมพ์ข้อความ..." 
                          value={chatText}
                          onChange={(e) => setChatText(e.target.value)}
                          className="flex-1 px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-all"
                        />

                        <button 
                          type="submit" 
                          disabled={isUploading || (!chatText.trim() && !chatFile)}
                          className="p-2.5 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-40 text-white rounded-xl font-medium shadow-md shadow-indigo-100 transition-all flex items-center justify-center"
                        >
                          <i data-lucide="send" className="w-4 h-4"></i>
                        </button>
                      </form>
                    </div>
                  </div>
                )}
              </div>
            )}
          </main>
        </div>
      );
    }

    ReactDOM.createRoot(document.getElementById('root')).render(<App />);
  </script>
</body>
</html>