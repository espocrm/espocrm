<p>{{assignerUserName}} 已將以下{{entityTypeLowerFirst}}指派給您。</p>
<p><strong>{{name}}</strong></p>
<p>開始時間：{{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>上層記錄：{{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">檢視記錄</a></p>