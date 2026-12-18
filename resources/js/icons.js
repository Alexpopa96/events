// Toate iconițele aplicației. Pentru alt pachet se modifică doar acest fișier.
import { h } from 'vue';
import { HugeiconsIcon } from '@hugeicons/vue';
import {
    Add01Icon,
    Alert02Icon,
    AlertCircleIcon,
    ArchiveIcon,
    ArrowDown01Icon,
    ArrowDown02Icon,
    ArrowLeft01Icon,
    ArrowLeft02Icon,
    ArrowLeftDoubleIcon,
    ArrowRight01Icon,
    ArrowRight02Icon,
    ArrowTurnBackwardIcon,
    ArrowUp02Icon,
    ArrowUpDownIcon,
    ArrowUpRight01Icon,
    BalanceScaleIcon,
    BarChartIcon,
    BirthdayCakeIcon,
    BookOpen01Icon,
    Bookmark02Icon,
    Briefcase01Icon,
    BubbleChatIcon,
    Building03Icon,
    BulbIcon,
    Calendar03Icon,
    Calendar04Icon,
    Call02Icon,
    Camera01Icon,
    Cancel01Icon,
    CancelCircleIcon,
    ChartDownIcon,
    ChartUpIcon,
    CheckmarkBadge01Icon,
    CheckmarkCircle02Icon,
    Clock01Icon,
    CloudUploadIcon,
    Comment01Icon,
    ComputerIcon,
    Copy01Icon,
    CreditCardIcon,
    DashboardSpeed01Icon,
    DashboardSquare01Icon,
    Delete02Icon,
    DollarCircleIcon,
    Download04Icon,
    FavouriteIcon,
    File02Icon,
    FlashIcon,
    GiftIcon,
    Globe02Icon,
    HashtagIcon,
    Home01Icon,
    House03Icon,
    Image01Icon,
    InboxIcon,
    InboxDownloadIcon,
    InformationCircleIcon,
    Key01Icon,
    Layers01Icon,
    LeftToRightListBulletIcon,
    LeftToRightListNumberIcon,
    Link01Icon,
    LinkSquare02Icon,
    Loading03Icon,
    Location01Icon,
    Logout03Icon,
    Mail01Icon,
    MapsIcon,
    Megaphone01Icon,
    Menu01Icon,
    Message01Icon,
    Message02Icon,
    Mic01Icon,
    MinusSignIcon,
    Money03Icon,
    MoreHorizontalIcon,
    MusicNote01Icon,
    Note01Icon,
    Notification03Icon,
    NotificationOff03Icon,
    NotificationSquareIcon,
    PaintBoardIcon,
    PaintBrush01Icon,
    PartyIcon,
    PencilIcon,
    PencilEdit02Icon,
    PlayCircleIcon,
    PowerIcon,
    RefreshIcon,
    Sad01Icon,
    Scissor01Icon,
    Search01Icon,
    SearchRemoveIcon,
    SentIcon,
    Settings02Icon,
    Share08Icon,
    ShieldUserIcon,
    SlidersHorizontalIcon,
    SmartPhone01Icon,
    SparklesIcon,
    SquareLock02Icon,
    StarIcon,
    Store01Icon,
    Tag01Icon,
    Task01Icon,
    TextAlignCenterIcon,
    TextAlignLeftIcon,
    TextAlignRightIcon,
    TextBoldIcon,
    TextClearIcon,
    TextItalicIcon,
    TextUnderlineIcon,
    Tick02Icon,
    TickDouble02Icon,
    TruckIcon,
    UnavailableIcon,
    UnfoldMoreIcon,
    UserIcon,
    UserAdd01Icon,
    UserCircleIcon,
    UserGroupIcon,
    UserMultipleIcon,
    Video01Icon,
    ViewIcon,
    ViewOffIcon,
    VolumeHighIcon,
    Wallet01Icon,
    ArrowExpand01Icon,
    ArrowShrink01Icon,
} from '@hugeicons/core-free-icons';

const make = (icon, { strokeWidth = 1.7, filled = false } = {}) => {
    const component = (props, { attrs }) => {
        const { 'stroke-width': ownStrokeWidth, ...rest } = attrs;

        return h(HugeiconsIcon, {
            ...rest,
            icon,
            strokeWidth: Number(ownStrokeWidth ?? strokeWidth),
            class: [rest.class, filled && 'icon-filled'],
        });
    };
    component.inheritAttrs = false;

    return component;
};

export const IconAlignCenter = make(TextAlignCenterIcon);
export const IconAlignLeft = make(TextAlignLeftIcon);
export const IconAlignRight = make(TextAlignRightIcon);
export const IconArchive = make(ArchiveIcon);
export const IconArrowDown = make(ArrowDown02Icon);
export const IconArrowLeft = make(ArrowLeft02Icon);
export const IconArrowLineLeft = make(ArrowLeftDoubleIcon);
export const IconArrowRight = make(ArrowRight02Icon);
export const IconArrowSquareOut = make(LinkSquare02Icon);
export const IconArrowTurnDownLeft = make(ArrowTurnBackwardIcon);
export const IconArrowUp = make(ArrowUp02Icon);
export const IconArrowUpRight = make(ArrowUpRight01Icon);
export const IconArrowsClockwise = make(RefreshIcon);
export const IconArrowsDownUp = make(ArrowUpDownIcon);
export const IconBell = make(Notification03Icon);
export const IconBellOff = make(NotificationOff03Icon);
export const IconBellRinging = make(NotificationSquareIcon);
export const IconBolt = make(FlashIcon);
export const IconBookOpen = make(BookOpen01Icon);
export const IconBookmark = make(Bookmark02Icon);
export const IconBriefcase = make(Briefcase01Icon);
export const IconBuilding = make(Building03Icon);
export const IconCake = make(BirthdayCakeIcon);
export const IconCalendarBlank = make(Calendar03Icon);
export const IconCalendarDays = make(Calendar04Icon);
export const IconCamera = make(Camera01Icon);
export const IconCaretDown = make(ArrowDown01Icon);
export const IconCaretLeft = make(ArrowLeft01Icon);
export const IconCaretRight = make(ArrowRight01Icon);
export const IconCaretUpDown = make(UnfoldMoreIcon);
export const IconChartBar = make(BarChartIcon);
export const IconChat = make(Message01Icon);
export const IconChatCircle = make(Comment01Icon);
export const IconChatText = make(BubbleChatIcon);
export const IconChats = make(Message02Icon);
export const IconChatsActive = make(Message02Icon, { strokeWidth: 2.3 });
export const IconCheck = make(Tick02Icon);
export const IconChecks = make(TickDouble02Icon);
export const IconCheckCircle = make(CheckmarkCircle02Icon);
export const IconCircleNotch = make(Loading03Icon);
export const IconClearFormat = make(TextClearIcon);
export const IconClipboardList = make(Task01Icon);
export const IconClock = make(Clock01Icon);
export const IconCloudUpload = make(CloudUploadIcon);
export const IconConfetti = make(PartyIcon);
export const IconCopy = make(Copy01Icon);
export const IconCreditCard = make(CreditCardIcon);
export const IconCurrency = make(DollarCircleIcon);
export const IconDesktop = make(ComputerIcon);
export const IconDeviceMobile = make(SmartPhone01Icon);
export const IconDotsThree = make(MoreHorizontalIcon);
export const IconDownloadSimple = make(Download04Icon);
export const IconEnvelope = make(Mail01Icon);
export const IconEye = make(ViewIcon);
export const IconEyeOff = make(ViewOffIcon);
export const IconFaceSad = make(Sad01Icon);
export const IconFileText = make(File02Icon);
export const IconGauge = make(DashboardSpeed01Icon);
export const IconGift = make(GiftIcon);
export const IconGlobe = make(Globe02Icon);
export const IconHash = make(HashtagIcon);
export const IconHeart = make(FavouriteIcon);
export const IconHeartFilled = make(FavouriteIcon, { filled: true });
export const IconHome = make(Home01Icon);
export const IconHomeActive = make(Home01Icon, { strokeWidth: 2.3 });
export const IconHouse = make(House03Icon);
export const IconImage = make(Image01Icon);
export const IconInboxArrowDown = make(InboxDownloadIcon);
export const IconInboxArrowDownActive = make(InboxDownloadIcon, { strokeWidth: 2.3 });
export const IconInfo = make(InformationCircleIcon);
export const IconKey = make(Key01Icon);
export const IconLightBulb = make(BulbIcon);
export const IconLink = make(Link01Icon);
export const IconList = make(Menu01Icon);
export const IconListBullets = make(LeftToRightListBulletIcon);
export const IconListNumbers = make(LeftToRightListNumberIcon);
export const IconLock = make(SquareLock02Icon);
export const IconMagnifyingGlass = make(Search01Icon);
export const IconMagnifyingGlassMinus = make(SearchRemoveIcon);
export const IconMap = make(MapsIcon);
export const IconMapPin = make(Location01Icon);
export const IconMegaphone = make(Megaphone01Icon);
export const IconMicrophone = make(Mic01Icon);
export const IconMinus = make(MinusSignIcon);
export const IconMoney = make(Money03Icon);
export const IconMusicNote = make(MusicNote01Icon);
export const IconNote = make(Note01Icon);
export const IconPaintBrush = make(PaintBrush01Icon);
export const IconPaperPlaneTilt = make(SentIcon);
export const IconExpand = make(ArrowExpand01Icon);
export const IconShrink = make(ArrowShrink01Icon);
export const IconPencil = make(PencilIcon);
export const IconPencilSimple = make(PencilEdit02Icon);
export const IconPhone = make(Call02Icon);
export const IconPlayCircle = make(PlayCircleIcon);
export const IconPlus = make(Add01Icon);
export const IconPower = make(PowerIcon);
export const IconProhibit = make(UnavailableIcon);
export const IconScale = make(BalanceScaleIcon);
export const IconScissors = make(Scissor01Icon);
export const IconSealCheck = make(CheckmarkBadge01Icon);
export const IconSettings = make(Settings02Icon);
export const IconShare = make(Share08Icon);
export const IconShieldCheck = make(ShieldUserIcon);
export const IconSignOut = make(Logout03Icon);
export const IconSliders = make(SlidersHorizontalIcon);
export const IconSparkle = make(SparklesIcon);
export const IconSpeaker = make(VolumeHighIcon);
export const IconSquaresFour = make(DashboardSquare01Icon);
export const IconSquaresFourActive = make(DashboardSquare01Icon, { strokeWidth: 2.3 });
export const IconStack = make(Layers01Icon);
export const IconStackActive = make(Layers01Icon, { strokeWidth: 2.3 });
export const IconStar = make(StarIcon);
export const IconStarFilled = make(StarIcon, { filled: true });
export const IconStorefront = make(Store01Icon);
export const IconSwatches = make(PaintBoardIcon);
export const IconTag = make(Tag01Icon);
export const IconTextBold = make(TextBoldIcon);
export const IconTextItalic = make(TextItalicIcon);
export const IconTextUnderline = make(TextUnderlineIcon);
export const IconTrash = make(Delete02Icon);
export const IconTray = make(InboxIcon);
export const IconTrendDown = make(ChartDownIcon);
export const IconTrendUp = make(ChartUpIcon);
export const IconTruck = make(TruckIcon);
export const IconUser = make(UserIcon);
export const IconUserCircle = make(UserCircleIcon);
export const IconUserPlus = make(UserAdd01Icon);
export const IconUsers = make(UserMultipleIcon);
export const IconUsersGroup = make(UserGroupIcon);
export const IconVideoCamera = make(Video01Icon);
export const IconWallet = make(Wallet01Icon);
export const IconWarning = make(Alert02Icon);
export const IconWarningCircle = make(AlertCircleIcon);
export const IconX = make(Cancel01Icon);
export const IconXCircle = make(CancelCircleIcon);
