# Forms: what each column means

An empty value is usually normal. The third column says when.

## The create / edit form page, box by box

Many lists are filled from **your own questions**. So build the questions first, then fill the rules.

**Number types** below means: عدد بدون اعشار، عدد اعشاری، اسلایدر، امتیاز، مدت زمان، محاسبهٔ خودکار.

### مشخصات فرم

| Box | Why it is empty | How to fill it |
|---|---|---|
| عنوان فرم | new form | type a name (required) |
| زمان باز شدن | optional | pick a date and time; empty = open now |
| زمان بسته شدن | optional | pick a time after the opening; empty = no end |
| پیام پس از ثبت | optional | message shown after sending |

### فیلدهای فرم (press «افزودن فیلد» for each question)

| Box | Why it is empty or hidden | How to fill it |
|---|---|---|
| عنوان فیلد | new question | type the question (required) |
| راهنمای فیلد | optional | a short help line |
| نام ستون در خروجی | filled by itself | leave it; English letters only; locked after publishing |
| نوع | starts as short text | pick the kind of answer |
| اندازهٔ فیلد | starts as full | full or half |
| الزامی | hidden for heading, note, calculated | switch on if it must be answered |
| شروع صفحهٔ تازه | only for «عنوان بخش» | switch on to start a new page |
| کمترین / بیشترین مقدار | only for whole number, decimal, slider | type numbers; required for a slider |
| گزینه‌ها | only for choice questions; starts with none | press «افزودن گزینه», type its text; number value only if you calculate with it |
| ستون‌های جدول | only for «جدول» | press «افزودن ستون» |
| محاسبه | only for «محاسبهٔ خودکار» | pick the kind first; the boxes below then appear |
| فیلدهای محاسبه | no number question above | for sum or multiply: add two number questions above, pick both |
| فیلد اول / فیلد دوم | nothing suitable above | subtract, divide: number questions above. Duration: time or date, both the same kind. Row sum: a table, then one of its number columns. Option number: a single-choice question. Running total: a number question |
| این فیلد فقط وقتی دیده شود که | nothing above (first question) | pick an earlier question, or leave empty = always shown |
| شرط | appears after picking a question | pick how to compare; text questions only offer «پر شده باشد» |
| مقدار | appears only for is / is not / one of | pick an option or type a number; options need text first |
| پر شدن خودکار از گزارش قبلی | no question of the same kind; hidden for heading, note, table, file | pick which previous answer to copy in |

### قوانین ثبت (all optional)

| Box | Why it is empty | How to fill it |
|---|---|---|
| فقط یک گزارش برای هر | empty = no limit | «فرد» and «تاریخ گزارش» are always there. Your questions appear only if **الزامی**, with no condition, and not text, file, table or calculated |
| جمع کل جدا برای هر | only needed for running totals | same list as above |
| فیلد تاریخ گزارش | no usable date question | add a «تاریخ» question, switch «الزامی» on, no condition, then pick it |
| مهلت ثبت پس از تاریخ گزارش | empty = no limit | number of days; 0 = same day only |
| تعداد پرسش در هر صفحه | has a default | move the slider |

### مخاطبان و تأییدکنندگان

| Box | Why it is empty | How to fill it |
|---|---|---|
| همهٔ کارکنان | off | switch on to give the form to everyone |
| افراد | optional | pick people |
| واحدها | optional | pick departments |
| تأییدکنندگان | empty = reports need no approval | pick who approves each filled report |
| تأییدکنندگان پیش از انتشار | empty = publish at once | pick who approves the form before it opens; not yourself |

Choose at least one of «همهٔ کارکنان», «افراد» or «واحدها», or nobody sees the form.
Approvers must be active staff who can use Forms.

## 1. Admin list of forms (what you see in the panel)

| Column | Meaning | Empty when |
|---|---|---|
| عنوان فرم | Form name | never |
| وضعیت | الگو = template, منتشر نشده = never published, در انتظار تأیید انتشار = waiting for publish approval, باز = open, بسته = closed by you, زمان‌بندی‌شده = opens later, مهلت تمام‌شده = deadline passed | never |
| تغییر منتشرنشده | Pencil = you edited after publishing and have not published again. Clock = waiting for approval | nothing is waiting to be published |
| نسخهٔ منتشرشده | Which published version people fill now | `-` = never published |
| سازنده | Who created it (hidden column) | the user no longer exists |
| تاریخ ایجاد | Created date (hidden column) | never |
| آخرین تغییر | Last change | never |

## 2. Table `forms` (phpMyAdmin)

One form has one **main row** (the one you edit) and one extra **frozen row** per published version.

| Column | Meaning | Empty when |
|---|---|---|
| id | Row number | never |
| root_id | For a version row: the main form it belongs to | main row |
| version | Version number | main row |
| live_id | The version people fill now | never published, and every version row |
| user_id | Creator, or who published the version | never |
| title | Form name | never |
| definition | The questions | nothing built yet |
| audience | Who must fill it | not chosen |
| settings | Options such as approvers and messages | no options set |
| is_template | 1 = template | never (0 or 1) |
| opens_at | Start time | opens immediately |
| closes_at | Deadline | no deadline |
| closed_at | When you closed it | not closed |
| history | Who did what and when (publish, close, approve) | nothing happened yet |
| awaiting | Open publish approval: who asked and who must still approve | no approval is waiting |
| lock_version | Stops two admins overwriting each other | never |
| created_at, updated_at | Dates | never |

## 3. Table `form_submissions` (the filled forms)

| Column | Meaning | Empty when |
|---|---|---|
| id | Report number | never |
| form_id | Which form | never |
| revision_id | Which version was filled | never |
| user_id | Who filled it | never |
| department_id | Their department at sending time | still a draft, or no department |
| status | draft, submitted, returned, approved, cancelled | never |
| slot_key | Internal key that stops duplicates | never |
| series_key | Internal key that links repeating reports | the form has no series |
| report_date | The date the report is about | not set yet, or the form has no date |
| awaiting | Who must still approve the report | no approval needed or all done |
| answers | The filled values | nothing filled |
| carry_state | Which values were copied in or typed by hand | nothing to remember |
| history | Who sent, returned or approved it | nothing happened yet |
| lock_version | Stops two tabs overwriting each other | never |
| submitted_at | When it was sent | still a draft |
| decided_at | When it was approved or returned | no decision yet |
| created_at, updated_at | Dates | never |
