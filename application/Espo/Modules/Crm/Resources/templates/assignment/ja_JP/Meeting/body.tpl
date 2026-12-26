<p>{{assignerUserName}} さんが次の{{entityTypeLowerFirst}}をあなたに割り当てました。</p>
<p><strong>{{name}}</strong></p>
<p>開始：{{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>親レコード：{{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">レコードを表示</a></p>