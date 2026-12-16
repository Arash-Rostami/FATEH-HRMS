<x-ui.forms.filters
    placeholder="جستجو در عنوان یا توضیح لینک..."
    searchModel="search"
    activeCondition="false"
    clearAction='this.$wire.set("search", "")'
    :filters="false"
    island="links"
/>
