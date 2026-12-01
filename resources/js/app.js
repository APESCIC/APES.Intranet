import {
    Activity,
    AlarmClock,
    AppWindow,
    Award,
    Bell,
    BellRing,
    Blocks,
    BookMarked,
    BookOpen,
    BookText,
    BookUser,
    Boxes,
    Briefcase,
    Building2,
    CalendarCheck,
    CalendarClock,
    CalendarDays,
    CalendarRange,
    ChartBar,
    ChartColumn,
    ChartPie,
    ChevronDown,
    CircleAlert,
    CircleUser,
    ClipboardCheck,
    ClipboardList,
    ClipboardPen,
    Clock,
    Cloud,
    createIcons,
    ExternalLink,
    FileCheck,
    FilePen,
    FilePenLine,
    FileStack,
    FileText,
    Files,
    FlaskConical,
    Folder,
    GraduationCap,
    Heart,
    HeartHandshake,
    History,
    IdCard,
    KeyRound,
    Landmark,
    LayoutDashboard,
    LayoutGrid,
    Library,
    LifeBuoy,
    Link,
    ListChecks,
    ListTodo,
    LogIn,
    LogOut,
    Mail,
    MapPin,
    Megaphone,
    Menu,
    MessagesSquare,
    MonitorCog,
    Moon,
    Network,
    Newspaper,
    Plus,
    Scale,
    ScrollText,
    Send,
    Settings2,
    Shield,
    ShieldCheck,
    ShieldHalf,
    Sun,
    Tags,
    Timer,
    UserPlus,
    UserRoundCheck,
    UserSearch,
    Users,
    Upload,
    X,
} from 'lucide';
import { initAppearance } from './shell/appearance.js';
import { initClockForm } from './operations/clock.js';
import { initSignaturePads } from './operations/signature.js';
import { initPushPreferences, registerPushServiceWorker } from './push.js';
import { initNotificationBell } from './shell/notification-bell.js';
import { initQaSwitcher } from './shell/qa-switcher.js';
import { initPhoneMenu } from './shell/phone-menu.js';
import { initTopNav } from './shell/top-nav.js';
import { initUserMenu } from './shell/user-menu.js';
import { initModulesStateDialog } from './admin/modules-state.js';
import { initHelpdeskTopicsEditor } from './helpdesk/topics-editor.js';

const icons = {
    Activity,
    AlarmClock,
    AppWindow,
    Award,
    Bell,
    BellRing,
    Blocks,
    BookMarked,
    BookOpen,
    BookText,
    BookUser,
    Boxes,
    Briefcase,
    Building2,
    CalendarCheck,
    CalendarClock,
    CalendarDays,
    CalendarRange,
    ChartBar,
    ChartColumn,
    ChartPie,
    ChevronDown,
    CircleAlert,
    CircleUser,
    ClipboardCheck,
    ClipboardList,
    ClipboardPen,
    Clock,
    Cloud,
    ExternalLink,
    FileCheck,
    FilePen,
    FilePenLine,
    FileStack,
    FileText,
    Files,
    FlaskConical,
    Folder,
    GraduationCap,
    Heart,
    HeartHandshake,
    History,
    IdCard,
    KeyRound,
    Landmark,
    LayoutDashboard,
    LayoutGrid,
    Library,
    LifeBuoy,
    Link,
    ListChecks,
    ListTodo,
    LogIn,
    LogOut,
    Mail,
    MapPin,
    Megaphone,
    Menu,
    MessagesSquare,
    MonitorCog,
    Moon,
    Network,
    Newspaper,
    Plus,
    Scale,
    ScrollText,
    Send,
    Settings2,
    Shield,
    ShieldCheck,
    ShieldHalf,
    Sun,
    Tags,
    Timer,
    UserPlus,
    UserRoundCheck,
    UserSearch,
    Users,
    Upload,
    X,
};

function init() {
    createIcons({
        icons,
        attrs: {
            'aria-hidden': 'true',
            focusable: 'false',
        },
    });
    initAppearance();
    initPhoneMenu();
    initTopNav();
    initUserMenu();
    initModulesStateDialog();
    initHelpdeskTopicsEditor();
    initQaSwitcher();
    initNotificationBell();
    initClockForm();
    initSignaturePads();
    initPushPreferences();
    // Register only — never ask for notification permission on page load.
    registerPushServiceWorker().catch(() => {});
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
