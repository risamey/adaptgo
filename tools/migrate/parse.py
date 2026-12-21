import re, json, sys, collections
F='/mnt/user-data/uploads/ceoallrz_adaptgo_2026-12-17_00-17-11_backup.sql'
WANT={'oc_ocfilter_filter_value','oc_ocfilter_filter_value_description','oc_ocfilter_filter_value_to_product','oc_ocfilter_filter_to_category','oc_product','oc_product_description','oc_product_image','oc_product_attribute','oc_product_to_category','oc_category','oc_category_description','oc_category_path','oc_url_alias','oc_manufacturer','oc_attribute','oc_attribute_description','oc_attribute_group_description','oc_product_option','oc_product_option_value','oc_option','oc_option_description','oc_option_value','oc_option_value_description','oc_product_special','oc_product_discount','oc_product_related','oc_language','oc_setting','oc_stock_status','oc_length_class_description','oc_weight_class_description','oc_news','oc_news_description','oc_information_description','oc_ocfilter_filter','oc_ocfilter_filter_description','oc_manufacturer_description','oc_product_to_store'}
line_re=re.compile(r"^INSERT INTO `(\w+)` \((.*?)\) VALUES \((.*)\);\s*$", re.S)
def parse_vals(s):
    out=[];i=0;n=len(s)
    while i<n:
        c=s[i]
        if c=="'":
            i+=1;buf=[]
            while i<n:
                c=s[i]
                if c=='\\': 
                    nx=s[i+1]; buf.append({'n':'\n','r':'\r','t':'\t','0':'\0'}.get(nx,nx)); i+=2; continue
                if c=="'":
                    if i+1<n and s[i+1]=="'": buf.append("'"); i+=2; continue
                    i+=1; break
                buf.append(c); i+=1
            out.append(''.join(buf))
        elif c in ', ': i+=1
        else:
            j=i
            while j<n and s[j]!=',': j+=1
            v=s[i:j].strip(); out.append(None if v=='NULL' else v); i=j
    return out
data=collections.defaultdict(list)
with open(F,encoding='utf-8',errors='replace') as f:
    for line in f:
        if not line.startswith('INSERT INTO'): continue
        m=line_re.match(line)
        if not m: continue
        t=m.group(1)
        if t not in WANT: continue
        cols=[c.strip(' `') for c in m.group(2).split(',')]
        vals=parse_vals(m.group(3))
        if len(cols)!=len(vals): print('MISMATCH',t,len(cols),len(vals),file=sys.stderr); continue
        data[t].append(dict(zip(cols,vals)))
json.dump(data,open('raw.json','w'),ensure_ascii=False)
for t in sorted(data): print(t,len(data[t]))
