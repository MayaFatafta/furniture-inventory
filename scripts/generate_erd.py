import subprocess, json
def q(sql):
    out = subprocess.run(["sudo","mariadb","-N","-B","information_schema","-e",sql],capture_output=True,text=True,check=True).stdout
    return [l.split("\t") for l in out.strip().split("\n") if l]
cols = q("SELECT TABLE_NAME,COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_KEY,EXTRA,ORDINAL_POSITION FROM COLUMNS WHERE TABLE_SCHEMA='furniture_inventory' ORDER BY TABLE_NAME,ORDINAL_POSITION")
fks = q("SELECT k.TABLE_NAME,k.COLUMN_NAME,k.REFERENCED_TABLE_NAME,k.CONSTRAINT_NAME FROM KEY_COLUMN_USAGE k WHERE k.TABLE_SCHEMA='furniture_inventory' AND k.REFERENCED_TABLE_NAME IS NOT NULL")
uniq = {(t,c) for t,c in q("SELECT s.TABLE_NAME,s.COLUMN_NAME FROM STATISTICS s WHERE s.TABLE_SCHEMA='furniture_inventory' AND s.NON_UNIQUE=0 AND s.INDEX_NAME<>'PRIMARY'")}
fkset = {(t,c) for t,c,_,_ in fks}
tables = {}
for t,c,ty,nul,key,extra,_ in cols:
    tables.setdefault(t,[]).append((c,ty,nul,key,extra))
labels = {("users","role_id"):"assigned to",("furniture_products","category_id"):"classifies",("application_settings","updated_by_user_id"):"latest updater",
 ("audit_records","user_id"):"performs",("physical_counts","submitted_by_user_id"):"submits",("physical_counts","product_id"):"counted in",
 ("count_decisions","count_id"):"receives one decision",("count_decisions","reviewed_by_user_id"):"reviews as Store Manager",
 ("stock_movements","decision_id"):"authorises one adjustment",("stock_movements","product_id"):"has movements",("stock_movements","recorded_by_user_id"):"records",
 ("stock_movements","adjustment_request_id"):"approval posts one movement",("adjustment_requests","product_id"):"concerns",
 ("adjustment_requests","requested_by_user_id"):"requests as Stock Clerk",("adjustment_requests","reviewed_by_user_id"):"decides as Store Manager",
 ("adjustment_requests","original_movement_id"):"original corrected by"}
L = ["@startuml","!pragma layout dot","skinparam dpi 200","skinparam defaultFontName Arial","skinparam shadowing false","skinparam linetype ortho",
     "skinparam nodesep 35","skinparam ranksep 55","hide circle","hide stereotype","hide methods","skinparam class {","  BackgroundColor #F3F6FC","  BorderColor #4A6A9B","  ArrowColor #222222","  FontSize 13","  AttributeFontSize 11","}",
     "skinparam class<<new>> {","  BackgroundColor #FFF4D6","  BorderColor #B8860B","}"]
order = ["roles","users","application_settings","audit_records","categories","furniture_products","physical_counts","count_decisions","stock_movements","adjustment_requests"]
for t in order:
    st = " <<new>>" if t=="adjustment_requests" else ""
    L.append(f'entity "{t}" as {t}{st} {{')
    for c,ty,nul,key,extra in tables[t]:
        tags=[]
        if key=="PRI": tags.append("PK")
        if (t,c) in fkset: tags.append("FK")
        if (t,c) in uniq: tags.append("UK")
        ty2 = ty.replace(" unsigned"," UNSIGNED").upper().replace("TINYINT(1)","BOOLEAN").replace("BIGINT(20)","BIGINT").replace("INT(11)","INT")
        n = "" if nul=="YES" else " NOT NULL"
        name = f"**{c}**" if key=="PRI" else c
        L.append(f"  {name} : {ty2}{n} {'['+','.join(tags)+']' if tags else ''}")
        if key=="PRI": L.append("  --")
    L.append("}")
for t,c,ref,_ in fks:
    nullable = [x for x in tables[t] if x[0]==c][0][2]=="YES"
    one_side = "|o" if nullable else "||"
    many = "o|" if (t,c) in uniq else "o{"
    lab = labels.get((t,c), c)
    L.append(f'{ref} {one_side}--{many} {t} : "{lab}"')
L.append("@enduml")
open("erd.puml","w").write("\n".join(L))
print(len(fks),"fks")
